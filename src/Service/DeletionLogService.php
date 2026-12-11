<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Löschprotokoll
 *
 * Hält jede Löschung von Antragsdaten fest, automatisch (Löschfristen, abgelaufene Bestätigungslinks, Kontakt in
 * Admidio gelöscht) und von Hand (Ablehnen mit Löschen des Kontakts, unbestätigten Antrag löschen). Das Protokoll
 * enthält keine personenbezogenen Daten des Antragstellers: keine Namen, keine E-Mail-Adressen, keine IDs von
 * Kontakten; nur die laufende Nummer des Antrags im Verlauf, Status, Monat von Eingang und Entscheidung, Grund,
 * angewandte Frist, ob ein Dokument gelöscht wurde, Auslöser und Zeitpunkt.
 *
 * Einsehen und als CSV exportieren dürfen Administratoren und die Rollen unter „Datenschutz“ (Berechtigungen).
 * Einträge werden nach der eigenen Frist des Protokolls (Standard 3 Jahre) automatisch gelöscht.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */
namespace AdmidioPlugin\DeclarationOfMembership\Service;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;

final class DeletionLogService
{
    /** Gründe einer Löschung */
    public const REASON_PERIOD_ACCEPTED = 'period_accepted';
    public const REASON_PERIOD_REFUSED = 'period_refused';
    public const REASON_CONTACT_DELETED = 'contact_deleted';
    public const REASON_REFUSED = 'refused';
    public const REASON_UNCONFIRMED_DELETED = 'unconfirmed_deleted';
    public const REASON_UNCONFIRMED_EXPIRED = 'unconfirmed_expired';

    /** Auslöser */
    public const TRIGGER_MANUAL = 'manual';
    public const TRIGGER_DAILY = 'daily';
    public const TRIGGER_LIST = 'list';
    public const TRIGGER_MAINTENANCE = 'maintenance';

    public const DEFAULT_LOG_YEARS = 3;

    /** @var string Auslöser der Löschungen in diesem Aufruf */
    private static string $trigger = self::TRIGGER_MANUAL;

    /** @var bool|null Ergebnis von isAvailable() für diesen Aufruf */
    private static ?bool $available = null;

    private function __construct()
    {
    }

    public static function getTableName(): string
    {
        return TABLE_PREFIX . '_plugin_pdm_deletion_log';
    }

    /**
     * Auslöser für die folgenden Löschungen setzen (täglich, Antragsliste, Wartungsaufgabe)
     */
    public static function setTrigger(string $trigger): void
    {
        self::$trigger = $trigger;
    }

    /**
     * Legt die Tabelle an, falls sie fehlt (Update-Schritte und erster Aufruf; neue Installationen: install.sql)
     *
     * @throws Exception
     */
    public static function createTable(): void
    {
        global $gDb;

        if (ConfigTable::tableExists(self::getTableName())) {
            return;
        }
        $gDb->queryPrepared('CREATE TABLE ' . self::getTableName() . ' (
                pdl_id              integer         unsigned    NOT NULL    AUTO_INCREMENT,
                pdl_org_id          integer         unsigned    NOT NULL,
                pdl_timestamp       timestamp                   NOT NULL    DEFAULT CURRENT_TIMESTAMP,
                pdl_record_id       integer         unsigned    NULL        DEFAULT NULL,
                pdl_status          varchar(20)                 NOT NULL,
                pdl_received        varchar(7)                  NULL        DEFAULT NULL,
                pdl_decided         varchar(7)                  NULL        DEFAULT NULL,
                pdl_reason          varchar(30)                 NOT NULL,
                pdl_period          varchar(10)                 NULL        DEFAULT NULL,
                pdl_paper           boolean                     NOT NULL    DEFAULT false,
                pdl_document        boolean                     NOT NULL    DEFAULT false,
                pdl_trigger         varchar(20)                 NOT NULL,
                PRIMARY KEY (pdl_id) )
                ENGINE = InnoDB
                DEFAULT CHARSET = utf8mb4
                COLLATE = utf8mb4_unicode_ci');
        self::$available = true;
    }

    /**
     * Ist die Tabelle vorhanden? Fehlt sie (Testversion vor dem Protokoll), wird sie angelegt.
     */
    public static function isAvailable(): bool
    {
        if (self::$available === null) {
            try {
                self::createTable();
                self::$available = ConfigTable::tableExists(self::getTableName());
            } catch (\Throwable) {
                self::$available = false;
            }
        }
        return self::$available;
    }

    /**
     * Eine Löschung festhalten
     *
     * @param int $orgId Organisation des Antrags
     * @param int|null $recordId laufende Nummer im Verlauf (pdr_id), falls vorhanden
     * @param string $status Status des Antrags bei der Löschung (open, accepted, refused, deleted)
     * @param string|null $received Zeitpunkt des Eingangs (nur der Monat wird gespeichert)
     * @param string|null $decided Zeitpunkt der Entscheidung (nur der Monat wird gespeichert)
     * @param string $reason Grund (REASON_…)
     * @param string|null $period angewandte Frist, z. B. 3Y oder 3M
     * @param bool $paper Papierantrag
     * @param bool $document ein Dokument wurde gelöscht
     * @throws Exception
     */
    public static function log(int $orgId, ?int $recordId, string $status, ?string $received, ?string $decided, string $reason,
        ?string $period = null, bool $paper = false, bool $document = false): void
    {
        global $gDb;

        if (!self::isAvailable()) {
            return;
        }
        $gDb->queryPrepared(
            'INSERT INTO ' . self::getTableName() . '
                    (pdl_org_id, pdl_timestamp, pdl_record_id, pdl_status, pdl_received, pdl_decided, pdl_reason, pdl_period,
                     pdl_paper, pdl_document, pdl_trigger)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ' . ($paper ? 'true' : 'false') . ', ' . ($document ? 'true' : 'false') . ', ?)',
            array($orgId, DATETIME_NOW, $recordId, $status, self::month($received), self::month($decided), $reason, $period, self::$trigger)
        );
    }

    /**
     * Löschung eines Eintrags im Verlauf festhalten
     *
     * @param array<string,mixed> $record Zeile aus adm_plugin_pdm_records
     * @throws Exception
     */
    public static function logRecord(array $record, string $reason, ?string $period = null, bool $document = false): void
    {
        self::log(
            (int) $record['pdr_org_id'],
            (int) $record['pdr_id'],
            (string) $record['pdr_status'],
            $record['pdr_received'] !== null ? (string) $record['pdr_received'] : null,
            ($record['pdr_decided'] ?? null) !== null ? (string) $record['pdr_decided'] : null,
            $reason,
            $period,
            self::isTrue($record['pdr_paper'] ?? false),
            $document
        );
    }

    /**
     * Einträge des Protokolls der aktuellen Organisation, neueste zuerst
     *
     * @return array<int,array<string,mixed>>
     * @throws Exception
     */
    public static function getEntries(int $limit = 0): array
    {
        global $gDb, $gCurrentOrgId;

        if (!self::isAvailable()) {
            return array();
        }
        $sql = 'SELECT * FROM ' . self::getTableName() . ' WHERE pdl_org_id = ? ORDER BY pdl_timestamp DESC, pdl_id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        return $gDb->queryPrepared($sql, array((int) $gCurrentOrgId))->fetchAll();
    }

    /**
     * Zahl der Einträge der aktuellen Organisation
     *
     * @throws Exception
     */
    public static function count(): int
    {
        global $gDb, $gCurrentOrgId;

        if (!self::isAvailable()) {
            return 0;
        }
        return (int) $gDb->queryPrepared('SELECT COUNT(*) FROM ' . self::getTableName() . ' WHERE pdl_org_id = ?', array((int) $gCurrentOrgId))->fetchColumn();
    }

    /**
     * Löscht Einträge des Protokolls, die älter als dessen Frist sind (alle Organisationen mit ihrer Einstellung)
     *
     * @return int Zahl der gelöschten Einträge
     * @throws Exception
     */
    public static function prune(): int
    {
        global $gDb;

        if (!self::isAvailable()) {
            return 0;
        }
        $deleted = 0;
        $orgIds = $gDb->queryPrepared('SELECT DISTINCT pdl_org_id FROM ' . self::getTableName())->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($orgIds as $orgId) {
            $years = max(1, (int) RecordService::orgSetting((int) $orgId, 'records', 'log_years', (string) self::DEFAULT_LOG_YEARS));
            $limit = (new \DateTime())->sub(new \DateInterval('P' . $years . 'Y'))->format('Y-m-d H:i:s');
            $deleted += $gDb->queryPrepared(
                'DELETE FROM ' . self::getTableName() . ' WHERE pdl_org_id = ? AND pdl_timestamp < ?',
                array((int) $orgId, $limit)
            )->rowCount();
        }
        return $deleted;
    }

    /**
     * Löscht die Tabelle (Entfernen des Plugins)
     *
     * @throws Exception
     */
    public static function dropTable(): void
    {
        global $gDb;

        if (ConfigTable::tableExists(self::getTableName())) {
            $gDb->queryPrepared('DROP TABLE ' . self::getTableName());
        }
    }

    /**
     * Wert einer Spalte vom Typ boolean (MySQL: 0/1, PostgreSQL: true/false bzw. t/f)
     */
    public static function isTrue(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 't' || $value === 'true';
    }

    /**
     * Nur Jahr und Monat (YYYY-MM) eines Zeitpunkts
     */
    private static function month(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        return substr($value, 0, 7);
    }
}

<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Verlauf der Anträge, Papieranträge und Löschfristen
 *
 * Jeder Antrag des eigenen Antragsverfahrens bekommt einen Eintrag in adm_plugin_pdm_records. Der Eintrag
 * enthält keine Formulardaten, nur den Status, Vor- und Nachname (damit er auch nach dem Löschen des
 * Kontakts lesbar bleibt), die Angaben zu einem Papierantrag und den Verweis auf das hochgeladene Dokument.
 *
 * Status: open (offen), accepted (angenommen), refused (abgelehnt), deleted (unbestätigt gelöscht oder abgelaufen)
 *
 * Löschfristen (zentral in den Einstellungen, je Organisation):
 * - angenommen: Ende der Mitgliedschaft in der Mitgliederrolle + N Jahre; der Kontakt selbst bleibt immer erhalten
 * - abgelehnt/gelöscht: Entscheidung + N Monate
 * Danach werden der Eintrag und das Dokument gelöscht. Ein Eintrag, dessen Kontakt in Admidio gelöscht wurde,
 * wird ebenfalls entfernt (außer abgelehnte/gelöschte Anträge innerhalb ihrer Frist).
 *
 * Dokumente liegen unter adm_my_files/declarationofmembership/documents/ mit zufälligem Namen ohne Endung.
 * Der Ordner ist per .htaccess gesperrt; abgerufen werden sie nur über modules/document.php.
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
use Admidio\Infrastructure\Utils\PhpIniUtils;
use Admidio\Users\Entity\User;
use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use Ramsey\Uuid\Uuid;

final class RecordService
{
    public const STATUS_OPEN = 'open';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REFUSED = 'refused';
    public const STATUS_DELETED = 'deleted';

    /** erlaubte Dateitypen für den unterschriebenen Papierantrag: MIME-Typ => Dateiendung beim Abruf */
    public const ALLOWED_TYPES = array(
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    );

    /** Standardwerte der Einstellungen (Abschnitt records) */
    public const DEFAULT_MAX_UPLOAD_MB = 5;
    public const DEFAULT_ACCEPTED_YEARS = 3;
    public const DEFAULT_REFUSED_MONTHS = 3;

    private function __construct()
    {
    }

    public static function getTableName(): string
    {
        return TABLE_PREFIX . '_plugin_pdm_records';
    }

    /**
     * Ordner der hochgeladenen Dokumente
     */
    public static function documentDir(): string
    {
        return ADMIDIO_PATH . FOLDER_DATA . '/' . Helper::PLUGIN_ID . '/documents';
    }

    /**
     * Legt die Tabelle an, falls sie fehlt (Update-Schritte; neue Installationen: db_scripts/install.sql)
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
                pdr_id              integer         unsigned    NOT NULL    AUTO_INCREMENT,
                pdr_uuid            varchar(36)                 NOT NULL,
                pdr_org_id          integer         unsigned    NOT NULL,
                pdr_usr_id          integer         unsigned    NULL        DEFAULT NULL,
                pdr_first_name      varchar(255)                NULL        DEFAULT NULL,
                pdr_last_name       varchar(255)                NULL        DEFAULT NULL,
                pdr_status          varchar(20)                 NOT NULL    DEFAULT \'open\',
                pdr_paper           boolean                     NOT NULL    DEFAULT false,
                pdr_signed_date     date                        NULL        DEFAULT NULL,
                pdr_entered_usr_id  integer         unsigned    NULL        DEFAULT NULL,
                pdr_received        timestamp                   NOT NULL    DEFAULT CURRENT_TIMESTAMP,
                pdr_decided         timestamp                   NULL        DEFAULT NULL,
                pdr_decided_usr_id  integer         unsigned    NULL        DEFAULT NULL,
                pdr_resolution_date date                        NULL        DEFAULT NULL,
                pdr_file            varchar(64)                 NULL        DEFAULT NULL,
                pdr_file_type       varchar(50)                 NULL        DEFAULT NULL,
                pdr_file_size       integer         unsigned    NULL        DEFAULT NULL,
                PRIMARY KEY (pdr_id) )
                ENGINE = InnoDB
                DEFAULT CHARSET = utf8mb4
                COLLATE = utf8mb4_unicode_ci');
    }

    /** @var bool|null Ergebnis von isAvailable() für diesen Seitenaufruf */
    private static ?bool $available = null;

    /**
     * Ist die Tabelle vorhanden? (vor dem Update-Schritt 50 noch nicht). Fehlt in einer Tabelle aus einer
     * früheren Testversion die Spalte für das Beschlussdatum, wird sie ergänzt.
     */
    public static function isAvailable(): bool
    {
        if (self::$available === null) {
            self::$available = ConfigTable::tableExists(self::getTableName());
            if (self::$available) {
                self::addResolutionColumn();
            }
        }
        return self::$available;
    }

    /**
     * Ergänzt die Spalte pdr_resolution_date (Datum des Vorstandsbeschlusses), falls sie fehlt.
     * Vorhandene Einträge bleiben unverändert.
     *
     * @throws Exception
     */
    public static function addResolutionColumn(): void
    {
        global $gDb;

        if (!ConfigTable::tableExists(self::getTableName())) {
            return;
        }
        if (!in_array('pdr_resolution_date', $gDb->getTableColumns(self::getTableName()), true)) {
            $gDb->queryPrepared('ALTER TABLE ' . self::getTableName() . ' ADD pdr_resolution_date date NULL DEFAULT NULL');
        }
    }

    /**
     * Größte erlaubte Dateigröße in Bytes: Einstellung, aber nie mehr, als PHP annimmt
     */
    public static function maxUploadBytes(ConfigTable $pPreferences): int
    {
        $mb = max(1, (int) ($pPreferences->config['records']['max_upload_mb'] ?? self::DEFAULT_MAX_UPLOAD_MB));
        return (int) min($mb * 1024 * 1024, self::phpUploadLimitBytes());
    }

    /**
     * Obergrenze von PHP (upload_max_filesize, post_max_size, memory_limit)
     */
    public static function phpUploadLimitBytes(): int
    {
        return max(1, PhpIniUtils::getUploadMaxSize());
    }

    /**
     * Neuen Eintrag für einen Antrag anlegen
     *
     * @param array{signed_date?:string,file?:array{name:string,type:string,size:int}|null}|null $paper Angaben zum Papierantrag
     * @throws Exception
     */
    public static function create(User $user, ?array $paper = null): void
    {
        global $gDb, $gCurrentOrgId, $gCurrentUserId;

        if (!self::isAvailable()) {
            return;
        }

        $file = $paper['file'] ?? null;
        $gDb->queryPrepared(
            'INSERT INTO ' . self::getTableName() . '
                    (pdr_uuid, pdr_org_id, pdr_usr_id, pdr_first_name, pdr_last_name, pdr_status, pdr_paper,
                     pdr_signed_date, pdr_entered_usr_id, pdr_received, pdr_file, pdr_file_type, pdr_file_size)
             VALUES (?, ?, ?, ?, ?, ?, ' . ($paper !== null ? 'true' : 'false') . ', ?, ?, ?, ?, ?, ?)',
            array(
                Uuid::uuid4()->toString(),
                (int) $gCurrentOrgId,
                (int) $user->getValue('usr_id'),
                (string) $user->getValue('FIRST_NAME'),
                (string) $user->getValue('LAST_NAME'),
                self::STATUS_OPEN,
                $paper !== null ? ($paper['signed_date'] ?? null) : null,
                $paper !== null ? (int) $gCurrentUserId : null,
                DATETIME_NOW,
                $file['name'] ?? null,
                $file['type'] ?? null,
                $file !== null ? (int) $file['size'] : null
            )
        );
    }

    /**
     * Entscheidung eintragen (angenommen, abgelehnt, gelöscht). Hat der Antrag noch keinen Eintrag
     * (Antrag aus einer Version vor diesem Verlauf) und ist ein Name bekannt, wird einer angelegt.
     *
     * @throws Exception
     */
    public static function decide(int $usrId, string $status, ?string $firstName = null, ?string $lastName = null, ?string $resolutionDate = null): void
    {
        global $gDb, $gCurrentOrgId, $gCurrentUserId;

        if (!self::isAvailable() || $usrId <= 0) {
            return;
        }

        $decidedBy = (int) ($gCurrentUserId ?? 0) > 0 ? (int) $gCurrentUserId : null;
        $updated = $gDb->queryPrepared(
            'UPDATE ' . self::getTableName() . '
                SET pdr_status = ?, pdr_decided = ?, pdr_decided_usr_id = ?, pdr_resolution_date = ?
              WHERE pdr_usr_id = ? AND pdr_status = ?',
            array($status, DATETIME_NOW, $decidedBy, $resolutionDate, $usrId, self::STATUS_OPEN)
        )->rowCount();

        if ($updated === 0 && ($firstName !== null || $lastName !== null)) {
            $gDb->queryPrepared(
                'INSERT INTO ' . self::getTableName() . '
                        (pdr_uuid, pdr_org_id, pdr_usr_id, pdr_first_name, pdr_last_name, pdr_status, pdr_received, pdr_decided, pdr_decided_usr_id, pdr_resolution_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array(Uuid::uuid4()->toString(), (int) $gCurrentOrgId, $usrId, $firstName, $lastName, $status, DATETIME_NOW, DATETIME_NOW, $decidedBy, $resolutionDate)
            );
        }
    }

    /**
     * Einträge eines Status der aktuellen Organisation, neueste Entscheidung zuerst
     *
     * @return array<int,array<string,mixed>>
     * @throws Exception
     */
    public static function getByStatus(array $statuses): array
    {
        global $gDb, $gCurrentOrgId;

        if (!self::isAvailable() || count($statuses) === 0) {
            return array();
        }

        $sql = 'SELECT pdr.*, usr.usr_uuid,
                       ent_first.usd_value AS entered_first_name, ent_last.usd_value AS entered_last_name
                  FROM ' . self::getTableName() . ' AS pdr
             LEFT JOIN ' . TBL_USERS . ' AS usr ON usr.usr_id = pdr.pdr_usr_id
             LEFT JOIN ' . TBL_USER_DATA . ' AS ent_first ON ent_first.usd_usr_id = pdr.pdr_entered_usr_id AND ent_first.usd_usf_id = ?
             LEFT JOIN ' . TBL_USER_DATA . ' AS ent_last ON ent_last.usd_usr_id = pdr.pdr_entered_usr_id AND ent_last.usd_usf_id = ?
                 WHERE pdr.pdr_org_id = ?
                   AND pdr.pdr_status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')
              ORDER BY COALESCE(pdr.pdr_decided, pdr.pdr_received) DESC, pdr.pdr_id DESC';

        return $gDb->queryPrepared($sql, array_merge(
            array(
                (int) $GLOBALS['gProfileFields']->getProperty('FIRST_NAME', 'usf_id'),
                (int) $GLOBALS['gProfileFields']->getProperty('LAST_NAME', 'usf_id'),
                (int) $gCurrentOrgId
            ),
            array_values($statuses)
        ))->fetchAll();
    }

    /**
     * Offene Einträge der aktuellen Organisation, nach Benutzer
     *
     * @return array<int,array<string,mixed>> usr_id => Eintrag
     * @throws Exception
     */
    public static function getOpenByUser(): array
    {
        $result = array();
        foreach (self::getByStatus(array(self::STATUS_OPEN)) as $row) {
            $result[(int) $row['pdr_usr_id']] = $row;
        }
        return $result;
    }

    /**
     * Zahl der Einträge je Status der aktuellen Organisation
     *
     * @return array<string,int>
     * @throws Exception
     */
    public static function countByStatus(): array
    {
        global $gDb, $gCurrentOrgId;

        $counts = array(self::STATUS_OPEN => 0, self::STATUS_ACCEPTED => 0, self::STATUS_REFUSED => 0, self::STATUS_DELETED => 0);
        if (!self::isAvailable()) {
            return $counts;
        }
        $statement = $gDb->queryPrepared(
            'SELECT pdr_status, COUNT(*) AS cnt FROM ' . self::getTableName() . ' WHERE pdr_org_id = ? GROUP BY pdr_status',
            array((int) $gCurrentOrgId)
        );
        while ($row = $statement->fetch()) {
            $counts[(string) $row['pdr_status']] = (int) $row['cnt'];
        }
        return $counts;
    }

    /**
     * Neuester Eintrag eines Antragstellers mit einem bestimmten Status
     *
     * @return array<string,mixed>|null
     * @throws Exception
     */
    public static function getLatestByUser(int $usrId, string $status): ?array
    {
        global $gDb;

        if (!self::isAvailable()) {
            return null;
        }
        $row = $gDb->queryPrepared(
            'SELECT * FROM ' . self::getTableName() . ' WHERE pdr_usr_id = ? AND pdr_status = ? ORDER BY pdr_id DESC',
            array($usrId, $status)
        )->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Eintrag der aktuellen Organisation über seine UUID
     *
     * @return array<string,mixed>|null
     * @throws Exception
     */
    public static function getByUuid(string $uuid): ?array
    {
        global $gDb, $gCurrentOrgId;

        if (!self::isAvailable()) {
            return null;
        }
        $row = $gDb->queryPrepared(
            'SELECT * FROM ' . self::getTableName() . ' WHERE pdr_uuid = ? AND pdr_org_id = ?',
            array($uuid, (int) $gCurrentOrgId)
        )->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Prüft das hochgeladene Dokument (Feld userfile[] des Formulars) und legt es im geschützten Ordner ab.
     *
     * @return array{name:string,type:string,size:int}|null null, wenn keine Datei gewählt wurde
     * @throws Exception bei unerlaubtem Typ, zu großer Datei oder Fehler beim Hochladen
     */
    public static function storeUpload(ConfigTable $pPreferences): ?array
    {
        global $gLogger;

        $files = $_FILES['userfile'] ?? null;
        if (!is_array($files) || !isset($files['error'])) {
            return null;
        }
        $error = is_array($files['error']) ? (int) ($files['error'][0] ?? UPLOAD_ERR_NO_FILE) : (int) $files['error'];
        $tmpName = is_array($files['tmp_name']) ? (string) ($files['tmp_name'][0] ?? '') : (string) $files['tmp_name'];
        $size = is_array($files['size']) ? (int) ($files['size'][0] ?? 0) : (int) $files['size'];

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $maxBytes = self::maxUploadBytes($pPreferences);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $size > $maxBytes) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_DOCUMENT_TOO_LARGE', array(self::formatBytes($maxBytes)));
        }
        if ($error !== UPLOAD_ERR_OK || $tmpName === '' || !is_uploaded_file($tmpName) || $size <= 0) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_DOCUMENT_UPLOAD_FAILED');
        }

        $type = self::detectType($tmpName);
        if ($type === null) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_DOCUMENT_TYPE_INVALID');
        }

        $dir = self::documentDir();
        self::ensureDir($dir);
        $name = bin2hex(random_bytes(24));
        if (!move_uploaded_file($tmpName, $dir . '/' . $name)) {
            $gLogger->warning('DeclarationOfMembership: uploaded document could not be stored');
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_DOCUMENT_UPLOAD_FAILED');
        }
        @chmod($dir . '/' . $name, 0640);

        return array('name' => $name, 'type' => $type, 'size' => $size);
    }

    /**
     * Bestimmt den Dateityp anhand des Inhalts (nicht anhand von Namen oder Angaben des Browsers).
     * Erlaubt sind PDF, JPEG und PNG; Bilder müssen sich als Bild lesen lassen.
     */
    public static function detectType(string $path): ?string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }
        $head = (string) fread($handle, 8);
        fclose($handle);

        $type = null;
        if (str_starts_with($head, '%PDF-')) {
            $type = 'application/pdf';
        } elseif (str_starts_with($head, "\xFF\xD8\xFF")) {
            $type = 'image/jpeg';
        } elseif ($head === "\x89PNG\r\n\x1A\n") {
            $type = 'image/png';
        }
        if ($type === null) {
            return null;
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo !== false ? (string) finfo_file($finfo, $path) : '';
            if ($mime !== '' && $mime !== $type) {
                return null;
            }
        }
        if ($type !== 'application/pdf') {
            $info = @getimagesize($path);
            if ($info === false || ($info['mime'] ?? '') !== $type) {
                return null;
            }
        }
        return $type;
    }

    /**
     * Gibt das Dokument eines Eintrags aus
     *
     * @param array<string,mixed> $record
     * @throws Exception
     */
    public static function sendDocument(array $record): void
    {
        $file = (string) ($record['pdr_file'] ?? '');
        $type = (string) ($record['pdr_file_type'] ?? '');
        $path = self::documentDir() . '/' . $file;
        if ($file === '' || !preg_match('/^[0-9a-f]{48}$/', $file) || !isset(self::ALLOWED_TYPES[$type]) || !is_file($path)) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_DOCUMENT_NOT_FOUND');
        }

        $baseName = preg_replace('/[^A-Za-z0-9_-]+/', '_', trim((string) $record['pdr_last_name'] . '_' . (string) $record['pdr_first_name'], '_'));
        $fileName = 'application_' . ($baseName !== '' ? $baseName : 'document') . '.' . self::ALLOWED_TYPES[$type];

        header('Content-Type: ' . $type);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: inline; filename="' . $fileName . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Referrer-Policy: no-referrer');
        readfile($path);
    }

    /**
     * Löscht einen Eintrag samt Dokument
     *
     * @throws Exception
     */
    public static function deleteRecord(int $pdrId, ?string $file): void
    {
        global $gDb;

        self::deleteFile($file);
        $gDb->queryPrepared('DELETE FROM ' . self::getTableName() . ' WHERE pdr_id = ?', array($pdrId));
    }

    /**
     * Löscht eine abgelegte Datei
     */
    public static function deleteFile(?string $file): void
    {
        if ($file !== null && preg_match('/^[0-9a-f]{48}$/', $file)) {
            $path = self::documentDir() . '/' . $file;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Wann ein Eintrag gelöscht wird (Datum Y-m-d) oder null, solange die Frist noch nicht läuft
     * (angenommen und noch Mitglied).
     *
     * @param array<string,mixed> $record
     * @throws Exception
     */
    public static function deletionDate(array $record, int $acceptedYears, int $refusedMonths, int $memberRoleId): ?string
    {
        global $gDb;

        $status = (string) $record['pdr_status'];
        if ($status === self::STATUS_REFUSED || $status === self::STATUS_DELETED) {
            $decided = new \DateTime((string) ($record['pdr_decided'] ?? $record['pdr_received']));
            return $decided->add(new \DateInterval('P' . max(0, $refusedMonths) . 'M'))->format('Y-m-d');
        }
        if ($status !== self::STATUS_ACCEPTED) {
            return null;
        }

        // angenommen: Ende der Mitgliedschaft in der Mitgliederrolle + Frist
        $row = $gDb->queryPrepared(
            'SELECT MAX(mem_end) AS mem_end, COUNT(*) AS cnt FROM ' . TBL_MEMBERS . ' WHERE mem_rol_id = ? AND mem_usr_id = ?',
            array($memberRoleId, (int) $record['pdr_usr_id'])
        )->fetch();
        if ($row !== false && (int) $row['cnt'] > 0) {
            $end = (string) $row['mem_end'];
            if ($end >= DATE_NOW) {
                return null;
            }
            return (new \DateTime($end))->add(new \DateInterval('P' . max(0, $acceptedYears) . 'Y'))->format('Y-m-d');
        }
        // keine Mitgliedschaft (mehr) in der Rolle: Frist ab der Entscheidung
        $decided = new \DateTime((string) ($record['pdr_decided'] ?? $record['pdr_received']));
        return $decided->add(new \DateInterval('P' . max(0, $acceptedYears) . 'Y'))->format('Y-m-d');
    }

    /**
     * Löscht Einträge und Dokumente, deren Frist abgelaufen ist, in allen Organisationen (jeweils mit deren
     * Einstellungen). Kontakte werden dabei nie gelöscht.
     *
     * @return int Zahl der gelöschten Einträge
     * @throws Exception
     */
    public static function cleanup(): int
    {
        global $gDb;

        if (!self::isAvailable()) {
            return 0;
        }

        $deleted = 0;
        $orgIds = $gDb->queryPrepared('SELECT DISTINCT pdr_org_id FROM ' . self::getTableName())->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($orgIds as $orgId) {
            $orgId = (int) $orgId;
            $acceptedYears = (int) self::orgSetting($orgId, 'records', 'accepted_years', (string) self::DEFAULT_ACCEPTED_YEARS);
            $refusedMonths = (int) self::orgSetting($orgId, 'records', 'refused_months', (string) self::DEFAULT_REFUSED_MONTHS);
            $memberRoleId = (int) self::orgSetting($orgId, 'application', 'member_role', '0');

            $rows = $gDb->queryPrepared(
                'SELECT pdr.*, usr.usr_id AS existing_usr_id
                   FROM ' . self::getTableName() . ' AS pdr
              LEFT JOIN ' . TBL_USERS . ' AS usr ON usr.usr_id = pdr.pdr_usr_id
                  WHERE pdr.pdr_org_id = ?',
                array($orgId)
            )->fetchAll();

            foreach ($rows as $row) {
                $status = (string) $row['pdr_status'];
                $userExists = $row['existing_usr_id'] !== null;
                $reason = null;
                $period = null;
                if (!$userExists && ($status === self::STATUS_OPEN || $status === self::STATUS_ACCEPTED)) {
                    // Kontakt wurde in Admidio gelöscht
                    $reason = DeletionLogService::REASON_CONTACT_DELETED;
                } else {
                    $date = self::deletionDate($row, $acceptedYears, $refusedMonths, $memberRoleId);
                    if ($date !== null && $date <= DATE_NOW) {
                        if ($status === self::STATUS_ACCEPTED) {
                            $reason = DeletionLogService::REASON_PERIOD_ACCEPTED;
                            $period = $acceptedYears . 'Y';
                        } else {
                            $reason = DeletionLogService::REASON_PERIOD_REFUSED;
                            $period = $refusedMonths . 'M';
                        }
                    }
                }
                if ($reason !== null) {
                    DeletionLogService::logRecord($row, $reason, $period, $row['pdr_file'] !== null);
                    self::deleteRecord((int) $row['pdr_id'], $row['pdr_file'] !== null ? (string) $row['pdr_file'] : null);
                    ++$deleted;
                }
            }
        }
        // Einträge des Löschprotokolls nach dessen eigener Frist
        DeletionLogService::prune();
        return $deleted;
    }

    /**
     * Liest eine Einstellung des Plugins für eine bestimmte Organisation
     *
     * @throws Exception
     */
    public static function orgSetting(int $orgId, string $section, string $key, string $default): string
    {
        global $gDb;

        $value = $gDb->queryPrepared(
            'SELECT plp_value FROM ' . ConfigTable::getTableNameStatic() . ' WHERE plp_org_id = ? AND plp_name = ?',
            array($orgId, ConfigTable::SHORTCUT . '__' . $section . '__' . $key)
        )->fetchColumn();
        return $value === false || $value === null ? $default : (string) $value;
    }

    /**
     * Löscht die Tabelle samt aller Dokumente (Deinstallation)
     *
     * @throws Exception
     */
    public static function dropTable(): void
    {
        global $gDb;

        if (!self::isAvailable()) {
            return;
        }
        $files = $gDb->queryPrepared('SELECT pdr_file FROM ' . self::getTableName() . ' WHERE pdr_file IS NOT NULL')->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($files as $file) {
            self::deleteFile((string) $file);
        }
        $gDb->queryPrepared('DROP TABLE ' . self::getTableName());
    }

    /**
     * Zahl der gespeicherten Dokumente (für den Hinweis vor dem Entfernen)
     *
     * @throws Exception
     */
    public static function countDocuments(): int
    {
        global $gDb;

        if (!self::isAvailable()) {
            return 0;
        }
        return (int) $gDb->queryPrepared('SELECT COUNT(*) FROM ' . self::getTableName() . ' WHERE pdr_file IS NOT NULL')->fetchColumn();
    }

    /**
     * Legt den geschützten Ordner an (mit Sperre für den direkten Abruf)
     */
    private static function ensureDir(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        foreach (array(dirname($dir), $dir) as $folder) {
            if (!is_file($folder . '/.htaccess')) {
                @file_put_contents($folder . '/.htaccess', "Require all denied\n");
            }
            if (!is_file($folder . '/index.html')) {
                @file_put_contents($folder . '/index.html', '');
            }
        }
    }

    /**
     * Bytes lesbar (z. B. 5 MB)
     */
    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return rtrim(rtrim(number_format($bytes / 1024 / 1024, 1, ',', ''), '0'), ',') . ' MB';
        }
        return (string) max(1, (int) round($bytes / 1024)) . ' KB';
    }
}

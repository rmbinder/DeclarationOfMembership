<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Konfiguration des Plugins
 *
 * Die Einstellungen liegen in der Tabelle <prefix>_plugin_preferences,
 * je Organisation und mit dem Kürzel „PDM__“. Die Tabelle teilen sich mehrere Plugins; dieses
 * Plugin liest und schreibt nur seine eigenen Zeilen.
 *
 * init()            : legt die Tabellen bei Bedarf an und ergänzt fehlende Einstellungen
 * save()            : schreibt die Konfiguration in die Datenbank
 * read()            : liest die Konfiguration aus der Datenbank
 * checkforupdate()  : vergleicht die Version des Plugins mit der in der Datenbank
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\DeclarationOfMembership\Config;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use AdmidioPlugin\DeclarationOfMembership\Helper;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

class ConfigTable
{
    /** Stand der Dateien (wird unter „Informationen“ angezeigt) */
    public const STAND = '11.12.2026';

    /** Kürzel, mit dem die Zeilen dieses Plugins in der gemeinsamen Tabelle beginnen */
    public const SHORTCUT = 'PDM';

    /**
     * Trennzeichen, mit dem Listen als Text gespeichert werden.
     * Achtung: Eine Änderung macht bereits gespeicherte Listen unlesbar.
     */
    public const DBTOKEN = '#_#';

    /** @var array<string,array<string,mixed>> Alle Konfigurationsdaten */
    public array $config = array();

    /** @var array<string,array<string,mixed>> Standardwerte einer Neuinstallation */
    public array $config_default = array();

    protected string $table_name;

    /** @var array<string,array<string,mixed>> */
    protected array $config_work = array();

    /**
     * Legt die Standardwerte fest; die Einstellungen liest erst read().
     */
    public function __construct()
    {
        $this->table_name = self::getTableNameStatic();
        $this->config_default = self::defaults();
    }

    /**
     * Name der gemeinsamen Konfigurationstabelle
     */
    public static function getTableNameStatic(): string
    {
        return TABLE_PREFIX . '_plugin_preferences';
    }

    /**
     * Version des Plugins laut plugin.json
     */
    public static function getVersion(): string
    {
        $plugin = PluginRegistry::get(Helper::PLUGIN_ID);
        return $plugin !== null ? $plugin->version : '';
    }

    /**
     * Standardwerte einer Neuinstallation
     *
     * @return array<string,array<string,mixed>>
     */
    public static function defaults(): array
    {
        $config = array();
        $config['main_texts'] = array();
        $config['cat_texts'] = array();
        $config['field_texts'] = array();

        $config['fields'] = array(
            'profile_fields' => array(''),
            'required_fields' => array('')
        );

        // die Organisation, für die die Beitrittserklärung gestellt wird, wenn kein Nutzer angemeldet ist
        $config['registration_org']['org_id'] = (int) ($GLOBALS['gCurrentOrgId'] ?? 0);

        $config['Plugininformationen']['version'] = '';
        $config['Plugininformationen']['stand'] = '';

        // weitere Rollen mit Zugriff auf die Einstellungen (Administratoren dürfen immer)
        $config['access']['preferences'] = array();
        // Rollen mit Zugriff auf die Antragsliste; sie werden auch über neue Anträge benachrichtigt
        $config['access']['applications'] = array();
        // Datenschutz-Rollen: dürfen nur das Löschprotokoll lesen und exportieren (Administratoren dürfen immer)
        $config['access']['privacy'] = array();

        $config['emailnotification'] = array(
            'access_to_module' => '0',
            'msg_subject' => '',
            'msg_body' => ''
        );

        $config['options']['kiosk_mode'] = 0;
        $config['options']['auto_login_name'] = 0;
        // Schutz vor Bots: 'altcha' = unsichtbares ALTCHA (Standard), 'admidio' = Bildcaptcha von Admidio
        // (ist es in Admidio ausgeschaltet, wird trotzdem ALTCHA verwendet)
        $config['options']['captcha'] = 'altcha';
        // geheimer Schlüssel für ALTCHA (wird automatisch erzeugt)
        $config['options']['altcha_secret'] = '';
        // Menüeintrag: 0 = Rechte aus der Menüverwaltung von Admidio, 1 = Besucher ohne Anmeldung und berechtigte Rollen.
        // Neue Installationen: 1 (angemeldete Mitglieder ohne Berechtigung sehen den Eintrag nicht). Fehlt der Wert in
        // einer bestehenden Konfiguration (z. B. Übernahme von 3.x), setzt read() 0, damit sich dort nichts ändert.
        $config['options']['menu_visibility'] = 1;
        // weitere Rollen, die den Menüeintrag bei menu_visibility = 1 sehen
        $config['options']['menu_roles'] = array();

        // Papieranträge und Löschfristen (siehe RecordService)
        $config['records'] = array(
            'max_upload_mb' => '5',
            'accepted_years' => '3',
            'refused_months' => '3',
            // Aufbewahrung des Löschprotokolls in Jahren
            'log_years' => '3'
        );

        // Antragsverfahren des Plugins (unabhängig von der Registrierung von Admidio)
        $config['application'] = array(
            'enabled' => '0',
            'applicant_role' => '0',
            'member_role' => '0',
            'optin' => '1',
            'optin_days' => '14',
            'delete_refused' => '1',
            'send_login' => '0',
            // Aufnahme per Vorstandsbeschluss: beim Aufnehmen das Datum des Beschlusses abfragen
            'resolution' => '0'
        );

        // Texte des Antragsverfahrens; leer = Standardtext aus der Sprachdatei
        $config['application_texts'] = array(
            'optin_subject' => '',
            'optin_body' => '',
            'notify_subject' => '',
            'notify_body' => '',
            'accept_subject' => '',
            'accept_body' => '',
            'refuse_subject' => '',
            'refuse_body' => '',
            'confirm_page' => '',
            'saved_page' => ''
        );

        $config['usr_login_name'] = array(
            'displayed' => '0',
            'required' => '0',
            'fieldtext' => ''
        );

        return $config;
    }

    /**
     * Ergänzt fehlende Einstellungen mit Standardwerten und entfernt Einstellungen, die das Plugin nicht
     * mehr kennt. Vorhandene Werte bleiben unverändert. Die Tabellen legt Admidio beim Installieren mit
     * db_scripts/install.sql an.
     */
    public function init(): void
    {
        $this->read();

        $this->config['Plugininformationen']['version'] = self::getVersion();
        $this->config['Plugininformationen']['stand'] = self::STAND;

        $config_ist = $this->config;

        foreach ($this->config_default as $section => $sectiondata) {
            foreach ($sectiondata as $key => $value) {
                if (isset($config_ist[$section][$key])) {
                    unset($config_ist[$section][$key]);
                } else {
                    $this->config[$section][$key] = $value;
                }
            }
            if ((isset($config_ist[$section]) && count($config_ist[$section]) === 0)
                || (isset($config_ist[$section]) && count($this->config_default[$section]) === 0)) {
                unset($config_ist[$section]);
            }
        }

        // übrig sind nur Einträge, die das Plugin nicht mehr verwendet (z. B. install/menu_item_id)
        foreach ($config_ist as $section => $sectiondata) {
            foreach ($sectiondata as $key => $value) {
                $GLOBALS['gDb']->queryPrepared(
                    'DELETE FROM ' . $this->table_name . ' WHERE plp_name = ? AND plp_org_id = ?',
                    array(self::SHORTCUT . '__' . $section . '__' . $key, $GLOBALS['gCurrentOrgId'])
                );
                unset($this->config[$section][$key]);
            }
            if (isset($this->config[$section]) && count($this->config[$section]) === 0) {
                unset($this->config[$section]);
            }
        }

        $this->save();
    }

    /**
     * Legt die gemeinsame Konfigurationstabelle an, falls es sie noch nicht gibt.
     * Nur für die Update-Schritte; bei einer neuen Installation legt db_scripts/install.sql sie an.
     */
    public static function createTable(): void
    {
        if (self::tableExists(self::getTableNameStatic())) {
            return;
        }
        $GLOBALS['gDb']->queryPrepared('CREATE TABLE ' . self::getTableNameStatic() . ' (
                plp_id      integer     unsigned not null AUTO_INCREMENT,
                plp_org_id  integer     unsigned not null,
                plp_name    varchar(255) not null,
                plp_value   text,
                primary key (plp_id) )
                ENGINE = InnoDB
                AUTO_INCREMENT = 1
                DEFAULT CHARSET = utf8mb4
                COLLATE = utf8mb4_unicode_ci');
    }

    /**
     * Schreibt die Konfigurationsdaten in die Datenbank
     */
    public function save(): void
    {
        global $gDb;

        $this->config_work = array();
        $statement = $gDb->queryPrepared(
            'SELECT plp_id, plp_name, plp_value FROM ' . $this->table_name . '
              WHERE plp_name LIKE ? AND (plp_org_id = ? OR plp_org_id IS NULL)',
            array(self::SHORTCUT . '__%', $GLOBALS['gCurrentOrgId'])
        );
        while ($row = $statement->fetch()) {
            $array = explode('__', (string) $row['plp_name']);
            if (count($array) < 3) {
                continue;
            }
            $this->config_work[$array[1]][$array[2]] = $row['plp_value'];
        }

        foreach ($this->config as $section => $sectiondata) {
            foreach ($sectiondata as $key => $value) {
                if (is_array($value)) {
                    // als Liste kennzeichnen: von Doppelklammern eingeschlossen
                    $value = '((' . implode(self::DBTOKEN, $value) . '))';
                }
                $plpName = self::SHORTCUT . '__' . $section . '__' . $key;

                $row = $gDb->queryPrepared(
                    'SELECT plp_id FROM ' . $this->table_name . '
                      WHERE plp_name = ? AND (plp_org_id = ? OR plp_org_id IS NULL)',
                    array($plpName, $GLOBALS['gCurrentOrgId'])
                )->fetchObject();

                if ($row !== false && isset($row->plp_id) && (string) $row->plp_id !== '') {
                    $gDb->queryPrepared('UPDATE ' . $this->table_name . ' SET plp_value = ? WHERE plp_id = ?', array($value, $row->plp_id));
                } else {
                    $gDb->queryPrepared(
                        'INSERT INTO ' . $this->table_name . ' (plp_org_id, plp_name, plp_value) VALUES (?, ?, ?)',
                        array($GLOBALS['gCurrentOrgId'], $plpName, $value)
                    );
                }
                unset($this->config_work[$section][$key]);
            }
        }

        // nicht mehr verwendete Kategorie- und Haupttexte löschen
        foreach (array('cat_texts', 'main_texts', 'field_texts') as $section) {
            foreach (array_keys($this->config_work[$section] ?? array()) as $key) {
                $gDb->queryPrepared(
                    'DELETE FROM ' . $this->table_name . ' WHERE plp_name = ? AND plp_org_id = ?',
                    array(self::SHORTCUT . '__' . $section . '__' . $key, $GLOBALS['gCurrentOrgId'])
                );
            }
        }
    }

    /**
     * Liest die Konfigurationsdaten der aktuellen Organisation aus der Datenbank
     */
    public function read(): void
    {
        if (!self::tableExists($this->table_name)) {
            $this->config = $this->config_default;
            return;
        }

        $statement = $GLOBALS['gDb']->queryPrepared(
            'SELECT plp_id, plp_name, plp_value FROM ' . $this->table_name . '
              WHERE plp_name LIKE ? AND (plp_org_id = ? OR plp_org_id IS NULL)',
            array(self::SHORTCUT . '__%', $GLOBALS['gCurrentOrgId'])
        );

        $existing = false;
        while ($row = $statement->fetch()) {
            $array = explode('__', (string) $row['plp_name']);
            if (count($array) < 3) {
                continue;
            }
            $existing = true;
            $value = (string) $row['plp_value'];
            if (str_starts_with($value, '((') && str_ends_with($value, '))')) {
                $this->config[$array[1]][$array[2]] = explode(self::DBTOKEN, substr($value, 2, -2));
            } else {
                $this->config[$array[1]][$array[2]] = $value;
            }
        }

        // bestehende Konfiguration ohne Einstellung zur Sichtbarkeit des Menüeintrags: bisheriges Verhalten beibehalten
        if ($existing && !isset($this->config['options']['menu_visibility'])) {
            $this->config['options']['menu_visibility'] = 0;
        }

        // fehlende Werte (z. B. vor dem ersten Speichern) mit den Standardwerten auffüllen
        foreach ($this->config_default as $section => $sectiondata) {
            foreach ($sectiondata as $key => $value) {
                if (!isset($this->config[$section][$key])) {
                    $this->config[$section][$key] = $value;
                }
            }
        }
    }

    /**
     * Prüft, ob eine Tabelle in der Datenbank existiert (MySQL/MariaDB und PostgreSQL)
     */
    public static function tableExists(string $tableName): bool
    {
        global $gDb;

        $schema = $gDb->getEngine() === Database::PDO_ENGINE_PGSQL ? 'current_schema()' : 'DATABASE()';
        $statement = $gDb->queryPrepared(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ' . $schema . ' AND LOWER(table_name) = LOWER(?)',
            array($tableName)
        );
        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * Muss die Konfiguration dieser Organisation ergänzt werden? (Version oder Stand weichen ab, oder
     * es gibt noch keine Konfiguration)
     */
    public function checkforupdate(): bool
    {
        if (!self::tableExists($this->table_name)) {
            return true;
        }

        foreach (array('version' => self::getVersion(), 'stand' => self::STAND) as $key => $expected) {
            $row = $GLOBALS['gDb']->queryPrepared(
                'SELECT plp_value FROM ' . $this->table_name . '
                  WHERE plp_name = ? AND (plp_org_id = ? OR plp_org_id IS NULL)',
                array(self::SHORTCUT . '__Plugininformationen__' . $key, $GLOBALS['gCurrentOrgId'])
            )->fetchObject();
            if ($row === false || !isset($row->plp_value) || (string) $row->plp_value === '' || (string) $row->plp_value !== (string) $expected) {
                return true;
            }
        }
        return false;
    }

    /**
     * Kürzel, mit dem die Einstellungen dieses Plugins in der Tabelle beginnen („PDM“)
     */
    public function getShortcut(): string
    {
        return self::SHORTCUT;
    }

    /**
     * Name der Konfigurationstabelle mit Präfix
     */
    public function getTableName(): string
    {
        return $this->table_name;
    }

    /**
     * Setzt die Organisation der Beitrittserklärung in allen Organisationen auf denselben Wert
     */
    public function updateOrgId(): void
    {
        $GLOBALS['gDb']->queryPrepared(
            'UPDATE ' . $this->table_name . ' SET plp_value = ? WHERE plp_name = ?',
            array((string) (int) $this->config['registration_org']['org_id'], self::SHORTCUT . '__registration_org__org_id')
        );
    }

    /**
     * Organisation, für die die Beitrittserklärung von Besuchern ausgefüllt wird (0 = keine festgelegt)
     */
    public function getRegOrgId(): int
    {
        if (!self::tableExists($this->table_name)) {
            return 0;
        }
        $statement = $GLOBALS['gDb']->queryPrepared(
            'SELECT plp_value FROM ' . $this->table_name . ' WHERE plp_name = ? ORDER BY plp_id',
            array(self::SHORTCUT . '__registration_org__org_id')
        );
        $value = $statement->fetchColumn();
        return $value === false ? 0 : (int) $value;
    }
}

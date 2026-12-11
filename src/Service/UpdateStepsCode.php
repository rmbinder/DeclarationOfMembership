<?php
/**
 ***********************************************************************************************
 * DeclarationOfMembership – Schritte beim Installieren und Aktualisieren (db_scripts/update_*.xml)
 *
 * Admidio führt die Schritte beim Installieren aus, wenn eine Version vor Admidio 6 übernommen wird
 * (siehe isTakeOver()), und zwar nach db_scripts/install.sql. Jeder Schritt läuft auch auf einer Datenbank, in der schon alles vorhanden
 * ist, und verändert vorhandene Daten nicht.
 *
 * Einstellungen einer Version 3.x (Tabelle …_plugin_preferences, Zeilen „PDM__…“) werden
 * unverändert weiterverwendet. Entfernt wird nur der Abschnitt „install“, den das Installations-
 * skript der Version 3.x angelegt hat. Den Menüeintrag der Version 3.x übernimmt Schritt 30.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\DeclarationOfMembership\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;
use AdmidioPlugin\DeclarationOfMembership\Helper;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

final class UpdateStepsCode
{
    private static Database $db;

    /**
     * Übernimmt die Datenbankverbindung von Admidio.
     */
    public static function setDatabase(Database $database): void
    {
        self::$db = $database;
    }

    /**
     * Wird eine Version vor Admidio 6 übernommen? Das ist der Fall, wenn die Konfigurationstabelle
     * schon Einstellungen der Beitrittserklärung enthält. Admidio führt dann bei der Installation die
     * Update-Schritte aus (Einstellungen ergänzen, alten Menüeintrag übernehmen).
     */
    public static function isTakeOver(): bool
    {
        $tableName = ConfigTable::getTableNameStatic();
        if (!self::$db->tableExists($tableName)) {
            return false;
        }

        $sql = 'SELECT COUNT(*) FROM ' . $tableName . ' WHERE SUBSTRING(plp_name, 1, 5) = ?';
        return (int) self::$db->queryPrepared($sql, array(ConfigTable::SHORTCUT . '__'))->fetchColumn() > 0;
    }

    /**
     * Legt die Konfigurationstabelle und die Tabelle für unbestätigte Anträge an, falls sie fehlen.
     * Vorhandene Tabellen bleiben mit ihren Daten unverändert.
     */
    public static function updateStep10TabellenAnlegen(): void
    {
        ConfigTable::createTable();
        ApplicationService::createTable();
        SpamProtection::createRateLimitTable();
    }

    /**
     * Ergänzt die Konfiguration der aktuellen Organisation um neue Einstellungen (vorhandene Werte
     * bleiben erhalten). Andere Organisationen werden beim ersten Aufruf des Plugins dort ergänzt.
     */
    public static function updateStep20KonfigurationErgaenzen(): void
    {
        // Version 3.x: Angaben des alten Installationsskripts (z. B. install__menu_item_id) in allen Organisationen entfernen
        self::$db->queryPrepared(
            'DELETE FROM ' . ConfigTable::getTableNameStatic() . ' WHERE SUBSTRING(plp_name, 1, 14) = ?',
            array(ConfigTable::SHORTCUT . '__install__')
        );

        $config = new ConfigTable();
        $config->init();
    }

    /**
     * Übernimmt einen vorhandenen Menüeintrag, der auf das Plugin zeigt (z. B. den der Version 3.x): Er gehört danach zu diesem Plugin, zeigt auf die neue Seite, bekommt das Icon
     * und die übersetzbaren Texte und verschwindet beim Entfernen des Plugins. Position im Menü und die
     * Rollen unter „Sichtbar für“ bleiben unverändert. Gibt es keinen solchen Eintrag, legt Admidio nach
     * diesem Schritt selbst einen neuen an.
     */
    public static function updateStep30MenueUebernehmen(): void
    {
        $komponente = (int) self::$db->queryPrepared(
            'SELECT com_id FROM ' . TBL_COMPONENTS . ' WHERE com_type = ? AND com_name_intern = ?',
            array(PluginRegistry::COMPONENT_TYPE, Helper::PLUGIN_ID)
        )->fetchColumn();
        if ($komponente === 0) {
            return;
        }

        $url = FOLDER_PLUGINS . '/' . Helper::PLUGIN_ID . '/modules/index.php';

        $eintraege = self::$db->queryPrepared(
            'SELECT men_id, men_name, men_description, men_icon FROM ' . TBL_MENU . '
              WHERE men_node = false
                AND (men_com_id IS NULL OR men_com_id = 0 OR men_com_id = ?)
                AND LOWER(men_url) LIKE ?
              ORDER BY men_id',
            array($komponente, '%/' . strtolower(Helper::PLUGIN_ID) . '/%')
        )->fetchAll(\PDO::FETCH_ASSOC);

        $nameInternFrei = (int) self::$db->queryPrepared(
            'SELECT COUNT(*) FROM ' . TBL_MENU . ' WHERE men_name_intern = ?',
            array(Helper::PLUGIN_ID)
        )->fetchColumn() === 0;

        foreach ($eintraege as $nr => $e) {
            $name = trim((string) $e['men_name']);
            if ($name === '') {
                $name = 'PLG_DECLARATION_OF_MEMBERSHIP_NAME';
            }
            $beschreibung = trim((string) $e['men_description']);
            if ($beschreibung === '') {
                $beschreibung = 'PLG_DECLARATION_OF_MEMBERSHIP_NAME_DESC';
            }
            $icon = trim((string) $e['men_icon']);
            $icon = ($icon === '' || $icon === 'person-fill-add') ? Helper::ICON : $icon;

            self::$db->queryPrepared(
                'UPDATE ' . TBL_MENU . ' SET men_com_id = ?, men_url = ?, men_icon = ?, men_name = ?, men_description = ? WHERE men_id = ?',
                array($komponente, $url, $icon, $name, $beschreibung, (int) $e['men_id'])
            );
            if ($nr === 0 && $nameInternFrei) {
                self::$db->queryPrepared(
                    'UPDATE ' . TBL_MENU . ' SET men_name_intern = ? WHERE men_id = ?',
                    array(Helper::PLUGIN_ID, (int) $e['men_id'])
                );
            }
        }
    }

    /**
     * Legt die Tabelle für unbestätigte Anträge an, falls sie fehlt. Die Version 4.0.0-beta.1 hat sie erst
     * beim ersten Antrag angelegt; ein Update von dort führt Schritt 10 nicht mehr aus. Eine vorhandene
     * Tabelle bleibt mit ihren Daten unverändert.
     */
    public static function updateStep35AntragstabelleAnlegen(): void
    {
        ApplicationService::createTable();
    }

    /**
     * Ab 4.0.0-beta.3: legt die Tabelle für die Obergrenze der Anträge an, wenn eine frühere Version 4.0
     * aktualisiert wird (eine neue Installation bekommt sie aus db_scripts/install.sql).
     */
    public static function updateStep40ObergrenzeTabelleAnlegen(): void
    {
        SpamProtection::createRateLimitTable();
    }

    /**
     * Ab 4.0.0-beta.3: legt die Tabelle für den Verlauf der Anträge (Archiv, Papieranträge, Löschfristen) an,
     * wenn eine frühere Version aktualisiert wird (eine neue Installation bekommt sie aus db_scripts/install.sql).
     */
    public static function updateStep50VerlaufTabelleAnlegen(): void
    {
        RecordService::createTable();
    }

    /**
     * Ab 4.0.0-beta.3: ergänzt im Verlauf der Anträge die Spalte für das Datum des Vorstandsbeschlusses, wenn die
     * Tabelle aus einer Testversion ohne diese Spalte stammt. Vorhandene Einträge bleiben unverändert.
     */
    public static function updateStep55BeschlussdatumErgaenzen(): void
    {
        RecordService::addResolutionColumn();
    }

    /**
     * Ab 4.0.0-beta.3: legt die Tabelle für das Löschprotokoll an, falls sie fehlt. Vorhandene Daten bleiben unverändert.
     */
    public static function updateStep60LoeschprotokollAnlegen(): void
    {
        DeletionLogService::createTable();
    }
}

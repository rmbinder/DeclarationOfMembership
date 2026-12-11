<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung: läuft beim Entfernen unter Administration → Erweiterungen vor uninstall.sql.
 *
 * Löscht die noch nicht bestätigten Anträge. Das sind gesperrte Benutzer (usr_valid = 0) mit allen
 * Angaben aus dem Formular, ggf. auch der IBAN. Ohne das Plugin könnte sie niemand mehr bestätigen,
 * sie blieben aber dauerhaft gespeichert. SQL allein kann Benutzer nicht sauber löschen, deshalb
 * geschieht das hier über Admidio. Bestätigte Antragsteller und Mitglieder bleiben erhalten.
 * Außerdem wird der Datenordner adm_my_files/declarationofmembership gelöscht (Markierungsdatei für
 * das tägliche Löschen abgelaufener Anträge).
 * Ein zweiter Lauf nach einem abgebrochenen Entfernen findet nichts mehr und schadet nicht.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use Admidio\Infrastructure\Utils\FileSystemUtils;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;
use AdmidioPlugin\DeclarationOfMembership\Service\DeletionLogService;
use AdmidioPlugin\DeclarationOfMembership\Service\RecordService;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

ApplicationService::dropTable();
RecordService::dropTable();
DeletionLogService::dropTable();

FileSystemUtils::deleteDirectoryIfExists(ADMIDIO_PATH . FOLDER_DATA . '/' . Helper::PLUGIN_ID, true);

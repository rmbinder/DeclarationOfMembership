<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung: läuft beim Entfernen unter Administration → Erweiterungen vor uninstall.sql.
 *
 * Löscht die noch nicht bestätigten Anträge. Das sind gesperrte Benutzer (usr_valid = 0) mit allen
 * Angaben aus dem Formular, ggf. auch der IBAN. Ohne das Plugin könnte sie niemand mehr bestätigen,
 * sie blieben aber dauerhaft gespeichert. SQL allein kann Benutzer nicht sauber löschen, deshalb
 * geschieht das hier über Admidio. Bestätigte Antragsteller und Mitglieder bleiben erhalten.
 * Ein zweiter Lauf nach einem abgebrochenen Entfernen findet nichts mehr und schadet nicht.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

ApplicationService::dropTable();

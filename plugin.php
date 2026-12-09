<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung (DeclarationOfMembership) – Einstiegsdatei des Plugins für Admidio 6
 *
 * Admidio bindet diese Datei einmal je Aufruf ein, wenn das Plugin installiert und für die
 * Organisation aktiviert ist. Sie meldet nur die Erweiterungen an und ist keine eigene Seite;
 * die Seiten liegen unter modules/. Die Sprachdateien unter languages/ lädt Admidio selbst.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use AdmidioPlugin\DeclarationOfMembership\Erweiterung;

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit('This page may not be called directly!');
}

/* Einstellungen unter Einstellungen → Erweiterungen und Hinweis beim Entfernen des Plugins */
Erweiterung::anmelden();

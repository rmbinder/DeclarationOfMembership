<?php
/**
 ***********************************************************************************************
 * DeclarationOfMembership – wird von Admidio bei der Installation ausgeführt
 *
 * Legt die Konfigurationstabelle an, falls sie fehlt. Die Einstellungen ergänzt das Plugin beim
 * ersten Aufruf in jeder Organisation selbst.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

ConfigTable::createTable();

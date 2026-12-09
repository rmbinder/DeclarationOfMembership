<?php
/**
 ***********************************************************************************************
 * DeclarationOfMembership – wird von Admidio bei der Installation ausgeführt
 *
 * Legt die Konfigurationstabelle und die Tabelle für unbestätigte Anträge an, falls sie fehlen. Die Einstellungen ergänzt das Plugin beim
 * ersten Aufruf in jeder Organisation selbst.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

ConfigTable::createTable();
ApplicationService::createTable();

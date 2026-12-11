<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Wartungsaufgabe für die Kommandozeile von Admidio
 *
 * `php admidio maintenance:run` führt alle angemeldeten Wartungsaufgaben aus und ist für einen Cronjob gedacht
 * (z. B. stündlich). Diese Aufgabe löscht abgelaufene unbestätigte Anträge, Einträge und Dokumente mit
 * abgelaufener Löschfrist (alle Organisationen mit ihren Fristen) und alte Einträge des Löschprotokolls.
 * Ohne Cronjob läuft dieselbe Bereinigung einmal am Tag beim ersten Seitenaufruf.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */
use Admidio\Infrastructure\Cli\CliTaskRegistry;
use AdmidioPlugin\DeclarationOfMembership\Erweiterung;
use AdmidioPlugin\DeclarationOfMembership\Service\DeletionLogService;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

CliTaskRegistry::registerMaintenanceJob(
    'declarationofmembership:cleanup',
    static function (): string {
        $deleted = Erweiterung::bereinigen(DeletionLogService::TRIGGER_MAINTENANCE);
        return $deleted . ' entries deleted';
    },
    'Delete expired unconfirmed applications, archive entries and documents after their deletion period, and old entries of the deletion log.'
);

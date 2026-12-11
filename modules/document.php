<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Dokument eines Papierantrags ansehen
 *
 * Gibt das hochgeladene Dokument (PDF, JPG, PNG) eines Antrags aus. Nur für angemeldete Genehmiger
 * (Berechtigung für die Antragsliste) und nur für Anträge der aktuellen Organisation.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 *
 * Parameters:
 *
 * record_uuid : UUID des Eintrags im Verlauf der Anträge
 *
 ***********************************************************************************************
 */
use Admidio\Infrastructure\Exception;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;
use AdmidioPlugin\DeclarationOfMembership\Service\RecordService;

try {
    require_once(__DIR__ . '/../../../system/common.php');
    require(__DIR__ . '/../../../system/login_valid.php');

    $getRecordUuid = admFuncVariableIsValid($_GET, 'record_uuid', 'uuid', array('requireValue' => true));

    $pPreferences = Helper::config();
    if (!ApplicationService::isUserAuthorizedForApplications($pPreferences)) {
        throw new Exception('SYS_NO_RIGHTS');
    }

    $record = RecordService::getByUuid($getRecordUuid);
    if ($record === null) {
        throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_DOCUMENT_NOT_FOUND');
    }

    RecordService::sendDocument($record);
} catch (Throwable $e) {
    handleException($e);
}

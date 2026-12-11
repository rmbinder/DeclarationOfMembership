<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Antragsliste
 *
 * Zeigt alle Antragsteller (Mitglieder der Antragsteller-Rolle) und die noch nicht bestätigten Anträge.
 * Antragsteller können aufgenommen oder abgelehnt werden.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 *
 * Parameters:
 *
 * mode      : list               - (Default) Liste anzeigen
 * tab       : open (Default), accepted, refused - Reiter der Liste (offene, angenommene, abgelehnte/gelöschte Anträge)
 *             accept             - Antragsteller aufnehmen (POST)
 *             refuse             - Antrag ablehnen (POST)
 *             delete_unconfirmed - unbestätigten Antrag löschen (POST)
 * user_uuid : UUID des Antragstellers (POST)
 * send_mail : beim Ablehnen eine E-Mail an den Antragsteller senden (POST, 1 oder fehlt)
 * resolution_date : beim Aufnehmen das Datum des Vorstandsbeschlusses (POST, Y-m-d; nur mit „Aufnahme per Vorstandsbeschluss“)
 *
 * Die Aktionen werden mit dem CSRF-Token eines Formularobjekts gesendet, das beim Anzeigen der Liste
 * in der Sitzung abgelegt wird (eines je Aktion, siehe createActionForms()).
 *
 ***********************************************************************************************
 */
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use Admidio\Users\Entity\User;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;
use AdmidioPlugin\DeclarationOfMembership\Erweiterung;
use AdmidioPlugin\DeclarationOfMembership\Service\DeletionLogService;
use AdmidioPlugin\DeclarationOfMembership\Service\RecordService;

try {
    require_once(__DIR__ . '/../../../system/common.php');
    require(__DIR__ . '/../../../system/login_valid.php');

    $getMode = admFuncVariableIsValid($_GET, 'mode', 'string', array(
        'defaultValue' => 'list',
        'validValues' => array('list', 'accept', 'refuse', 'delete_unconfirmed')
    ));

    $getTab = admFuncVariableIsValid($_GET, 'tab', 'string', array(
        'defaultValue' => 'open',
        'validValues' => array('open', 'accepted', 'refused')
    ));

    $pPreferences = Helper::config();

    // nur berechtigte Benutzer dürfen die Antragsliste aufrufen
    if (! ApplicationService::isUserAuthorizedForApplications($pPreferences)) {
        throw new Exception('SYS_NO_RIGHTS');
    }

    $applicationService = new ApplicationService($pPreferences);
    $urlList = Helper::url('applications.php');

    if ($getMode !== 'list') {
        // alle Aktionen nur per POST und mit gültigem CSRF-Token
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new Exception('SYS_INVALID_PAGE_VIEW');
        }
        // das Formularobjekt der Aktion prüft CSRF-Token und gesendete Felder
        $actionForm = $gCurrentSession->getFormObject((string) ($_POST['adm_csrf_token'] ?? ''));
        if ($actionForm->getId() !== 'adm_pdm_application_' . $getMode) {
            throw new Exception('SYS_INVALID_PAGE_VIEW');
        }
        $formValues = $actionForm->validate($_POST);

        if (! $applicationService->isEnabled() || count($applicationService->getConfigurationErrors()) > 0) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_NOT_CONFIGURED');
        }

        $postUserUuid = admFuncVariableIsValid($formValues, 'user_uuid', 'uuid', array('requireValue' => true));

        if ($getMode === 'delete_unconfirmed') {
            $applicationService->deleteUnconfirmedApplication($postUserUuid);
            $message = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_UNCONFIRMED_DELETED');
        } else {
            $user = new User($gDb, $gProfileFields);
            if (! $user->readDataByUuid($postUserUuid) || ! $applicationService->isApplicant($user)) {
                throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_NO_APPLICANT');
            }
            $name = $user->getValue('FIRST_NAME') . ' ' . $user->getValue('LAST_NAME');

            if ($getMode === 'accept') {
                $resolutionDate = null;
                if ($applicationService->isResolutionEnabled()) {
                    // Datum des Vorstandsbeschlusses: Pflicht, gültig und nicht in der Zukunft
                    $value = trim((string) ($formValues['resolution_date'] ?? ''));
                    $date = \DateTime::createFromFormat('!Y-m-d', $value);
                    if ($date === false || $date->format('Y-m-d') !== $value) {
                        throw new Exception('SYS_DATE_INVALID', array($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RESOLUTION_DATE'), 'YYYY-MM-DD'));
                    }
                    if ($value > DATE_NOW) {
                        throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_RESOLUTION_DATE_FUTURE');
                    }
                    $resolutionDate = $value;
                }
                $applicationService->acceptApplicant($user, $resolutionDate);
                $message = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICANT_ACCEPTED', array($name));
            } else {
                $applicationService->refuseApplicant($user, (string) ($formValues['send_mail'] ?? '0') === '1');
                $message = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICANT_REFUSED', array($name));
            }
        }

        foreach ($applicationService->getMailErrors() as $mailError) {
            $message .= '<br /><br /><strong>' . $mailError . '</strong>';
        }

        $gMessage->setForwardUrl($urlList, count($applicationService->getMailErrors()) > 0 ? 0 : 2000);
        $gMessage->show($message);
        // => EXIT
    }

    // ************************************************************************
    // Liste anzeigen
    // ************************************************************************

    // abgelaufene, nicht bestätigte Anträge entfernen
    // abgelaufene unbestätigte Anträge, Einträge und Dokumente mit abgelaufener Löschfrist entfernen
    if ($applicationService->isEnabled()) {
        Erweiterung::bereinigen(DeletionLogService::TRIGGER_LIST);
    } else {
        DeletionLogService::setTrigger(DeletionLogService::TRIGGER_LIST);
        RecordService::cleanup();
        DeletionLogService::setTrigger(DeletionLogService::TRIGGER_MANUAL);
    }

    $headline = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATIONS');
    $gNavigation->addUrl(CURRENT_URL, $headline);

    $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership_applications', $headline);
    $page->addCssFile(Helper::asset('app.css'));

    $isReady = $applicationService->isEnabled() && count($applicationService->getConfigurationErrors()) === 0;
    if ($isReady) {
        $page->addPageFunctionsMenuItem('menu_item_pdm_paper', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PAPER_APPLICATION_NEW'), Helper::url('index.php', array('mode' => 'paper')), 'bi-file-earmark-plus');
    }
    if (Helper::isUserAuthorizedForDeletionLog($pPreferences)) {
        $page->addPageFunctionsMenuItem('menu_item_pdm_deletion_log', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_LOG'), Helper::url('deletion_log.php'), 'bi-journal-x');
    }
    $page->addPageFunctionsMenuItem('menu_item_pdm_form', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ONLINE_FORM'), Helper::url('index.php', array('mode' => 'form')), Helper::ICON);
    $page->addTemplateFolder(Helper::templateDir());

    $applicants = array();
    $unconfirmed = array();
    $showUnconfirmed = false;
    $days = (int) $pPreferences->config['application']['optin_days'];

    $records = array();
    $recordCounts = RecordService::countByStatus();
    $acceptedYears = (int) ($pPreferences->config['records']['accepted_years'] ?? RecordService::DEFAULT_ACCEPTED_YEARS);
    $refusedMonths = (int) ($pPreferences->config['records']['refused_months'] ?? RecordService::DEFAULT_REFUSED_MONTHS);

    if ($isReady && $getTab !== 'open') {
        // Archiv: angenommene bzw. abgelehnte/gelöschte Anträge aus dem Verlauf
        $statuses = $getTab === 'accepted' ? array(RecordService::STATUS_ACCEPTED) : array(RecordService::STATUS_REFUSED, RecordService::STATUS_DELETED);
        $memberRoleId = (int) $pPreferences->config['application']['member_role'];
        foreach (RecordService::getByStatus($statuses) as $row) {
            $deletion = RecordService::deletionDate($row, $acceptedYears, $refusedMonths, $memberRoleId);
            $records[] = array(
                'name' => trim($row['pdr_last_name'] . ', ' . $row['pdr_first_name'], ', '),
                'profileUrl' => $row['usr_uuid'] !== null && $getTab === 'accepted'
                    ? SecurityUtils::encodeUrl(ADMIDIO_URL . FOLDER_MODULES . '/profile/profile.php', array('user_uuid' => $row['usr_uuid'])) : '',
                'received' => pdmFormatDate($row['pdr_received']),
                'paper' => pdmIsTrue($row['pdr_paper']),
                'signed' => pdmFormatDate($row['pdr_signed_date']),
                'enteredBy' => trim($row['entered_first_name'] . ' ' . $row['entered_last_name']),
                'decided' => pdmFormatDate($row['pdr_decided']),
                'resolution' => pdmFormatDate($row['pdr_resolution_date'] ?? null),
                'status' => (string) $row['pdr_status'],
                'deletion' => $deletion !== null ? pdmFormatDate($deletion) : '',
                'documentUrl' => $row['pdr_file'] !== null ? Helper::url('document.php', array('record_uuid' => $row['pdr_uuid'])) : ''
            );
        }
    }

    if ($isReady) {
        $openRecords = RecordService::getOpenByUser();
        // offene Anträge; lange offene Anträge kennzeichnen: personenbezogene Daten sollen nicht unbegrenzt liegen bleiben
        $longOpenSince = date('Y-m-d', strtotime('-90 days'));
        foreach ($applicationService->getApplicants() as $applicant) {
            $fullName = trim($applicant['first_name'] . ' ' . $applicant['last_name']);
            $applicants[] = array(
                'uuid' => $applicant['usr_uuid'],
                'name' => trim($applicant['last_name'] . ', ' . $applicant['first_name'], ', '),
                'email' => $applicant['email'],
                'profileUrl' => SecurityUtils::encodeUrl(ADMIDIO_URL . FOLDER_MODULES . '/profile/profile.php', array('user_uuid' => $applicant['usr_uuid'])),
                'date' => pdmFormatDate($applicant['mem_begin']),
                'longOpen' => (string) $applicant['mem_begin'] < $longOpenSince,
                'paper' => isset($openRecords[(int) $applicant['usr_id']]) && pdmIsTrue($openRecords[(int) $applicant['usr_id']]['pdr_paper']),
                'signed' => isset($openRecords[(int) $applicant['usr_id']]) ? pdmFormatDate($openRecords[(int) $applicant['usr_id']]['pdr_signed_date']) : '',
                'documentUrl' => isset($openRecords[(int) $applicant['usr_id']]) && $openRecords[(int) $applicant['usr_id']]['pdr_file'] !== null
                    ? Helper::url('document.php', array('record_uuid' => $openRecords[(int) $applicant['usr_id']]['pdr_uuid'])) : '',
                'acceptConfirm' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACCEPT_CONFIRM', array($fullName)),
                'refuseConfirm' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_REFUSE_CONFIRM', array($fullName))
            );
        }

        // noch nicht bestätigte Anträge
        $unconfirmedRows = $applicationService->getUnconfirmedApplications();
        $showUnconfirmed = $applicationService->isOptinEnabled() || count($unconfirmedRows) > 0;
        foreach ($unconfirmedRows as $row) {
            $validUntil = (new \DateTime((string) $row['pda_timestamp']))->add(new \DateInterval('P' . max(1, $days) . 'D'))->format('Y-m-d H:i:s');
            $unconfirmed[] = array(
                'uuid' => $row['usr_uuid'],
                'name' => trim($row['last_name'] . ', ' . $row['first_name'], ', '),
                'email' => $row['email'],
                'received' => pdmFormatDate($row['pda_timestamp'], true),
                'validUntil' => pdmFormatDate($validUntil, true),
                'deleteConfirm' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETE_UNCONFIRMED_CONFIRM', array(trim($row['first_name'] . ' ' . $row['last_name'])))
            );
        }
    }

    $page->assignSmartyVariable('pdmTab', $getTab);
    $page->assignSmartyVariable('pdmTabs', array(
        'open' => array('url' => Helper::url('applications.php'), 'label' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TAB_OPEN'), 'icon' => 'bi-person-check', 'count' => count($applicants)),
        'accepted' => array('url' => Helper::url('applications.php', array('tab' => 'accepted')), 'label' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TAB_ACCEPTED'), 'icon' => 'bi-archive', 'count' => $recordCounts[RecordService::STATUS_ACCEPTED]),
        'refused' => array('url' => Helper::url('applications.php', array('tab' => 'refused')), 'label' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TAB_REFUSED'), 'icon' => 'bi-x-circle', 'count' => $recordCounts[RecordService::STATUS_REFUSED] + $recordCounts[RecordService::STATUS_DELETED])
    ));
    $page->assignSmartyVariable('pdmRecords', $records);
    $page->assignSmartyVariable('pdmRetentionDesc', $getTab === 'accepted'
        ? $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ARCHIVE_ACCEPTED_DESC', array((string) $acceptedYears))
        : $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ARCHIVE_REFUSED_DESC', array((string) $refusedMonths)));
    $page->assignSmartyVariable('pdmEnabled', $applicationService->isEnabled());
    $page->assignSmartyVariable('pdmConfigurationErrors', $applicationService->isEnabled() ? $applicationService->getConfigurationErrors() : array());
    $page->assignSmartyVariable('pdmReady', $isReady);
    $page->assignSmartyVariable('pdmApplicants', $applicants);
    $page->assignSmartyVariable('pdmShowUnconfirmed', $showUnconfirmed);
    $page->assignSmartyVariable('pdmUnconfirmed', $unconfirmed);
    $page->assignSmartyVariable('pdmUnconfirmedDesc', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_UNCONFIRMED_APPLICATIONS_DESC', array($days)));
    $page->assignSmartyVariable('pdmEmailLabel', $gProfileFields->getProperty('EMAIL', 'usf_name'));
    $page->assignSmartyVariable('pdmResolution', $applicationService->isResolutionEnabled());
    $page->assignSmartyVariable('pdmToday', DATE_NOW);
    $page->assignSmartyVariable('pdmActionForms', $isReady ? createActionForms($urlList, $applicationService->isResolutionEnabled()) : array());
    $page->addHtmlByTemplate('applications.plugin.declarationofmembership.tpl');
    $page->addJavascript('
        $("form.pdm-application-action").on("submit", function (event) {
            if (!window.confirm($(this).data("confirm"))) {
                event.preventDefault();
            }
        });', true);

    $page->show();
} catch (Throwable $e) {
    handleException($e);
}

/**
 * Legt für jede Aktion der Liste (aufnehmen, ablehnen, unbestätigten Antrag löschen) ein Formularobjekt
 * in der Sitzung ab. Alle Zeilen einer Aktion senden dessen CSRF-Token; beim Absenden prüft
 * FormPresenter::validate() das Token und dass nur die Felder des Formulars gesendet wurden.
 *
 * @param string $urlList Adresse der Antragsliste
 * @param bool $resolution beim Aufnehmen das Datum des Vorstandsbeschlusses abfragen
 * @return array<string,array{action:string,token:string}> Ziel und CSRF-Token je Aktion
 * @throws Exception
 */
function createActionForms(string $urlList, bool $resolution = false): array
{
    global $gCurrentSession, $gL10n;

    $forms = array();
    foreach (array('accept', 'refuse', 'delete_unconfirmed') as $mode) {
        $action = SecurityUtils::encodeUrl($urlList, array('mode' => $mode));
        $form = new FormPresenter('adm_pdm_application_' . $mode, 'applications.plugin.declarationofmembership.tpl', $action);
        $form->addInput('user_uuid', '', '', array('property' => FormPresenter::FIELD_HIDDEN));
        if ($mode === 'accept' && $resolution) {
            $form->addInput('resolution_date', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RESOLUTION_DATE'), DATE_NOW, array(
                'type' => 'date',
                'property' => FormPresenter::FIELD_REQUIRED
            ));
        }
        if ($mode === 'refuse') {
            $form->addCheckbox('send_mail', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SEND_REFUSE_MAIL'), true);
        }
        $gCurrentSession->addFormObject($form);
        $forms[$mode] = array('action' => $action, 'token' => $form->getCsrfToken());
    }
    return $forms;
}

/**
 * Datum (und Uhrzeit) im Format der Einstellungen von Admidio
 *
 * @param mixed $value Datum aus der Datenbank
 * @param bool $withTime auch die Uhrzeit ausgeben
 * @return string leer, wenn kein Datum angegeben ist
 */
function pdmFormatDate($value, bool $withTime = false): string
{
    global $gSettingsManager;

    if ($value === null || $value === '') {
        return '';
    }
    $date = new \DateTime((string) $value);
    return $date->format($gSettingsManager->getString('system_date') . ($withTime ? ' ' . $gSettingsManager->getString('system_time') : ''));
}

/**
 * Wert einer Spalte vom Typ boolean (MySQL: 0/1, PostgreSQL: true/false bzw. t/f)
 */
function pdmIsTrue($value): bool
{
    return $value === true || $value === 1 || $value === '1' || $value === 't' || $value === 'true';
}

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
 *             accept             - Antragsteller aufnehmen (POST)
 *             refuse             - Antrag ablehnen (POST)
 *             delete_unconfirmed - unbestätigten Antrag löschen (POST)
 * user_uuid : UUID des Antragstellers (POST)
 * send_mail : beim Ablehnen eine E-Mail an den Antragsteller senden (POST, 1 oder fehlt)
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

try {
    require_once(__DIR__ . '/../../../system/common.php');
    require(__DIR__ . '/../../../system/login_valid.php');

    $getMode = admFuncVariableIsValid($_GET, 'mode', 'string', array(
        'defaultValue' => 'list',
        'validValues' => array('list', 'accept', 'refuse', 'delete_unconfirmed')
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
                $applicationService->acceptApplicant($user);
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
    if ($applicationService->isEnabled()) {
        $applicationService->deleteExpiredApplications();
    }

    $headline = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATIONS');
    $gNavigation->addUrl(CURRENT_URL, $headline);

    $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership_applications', $headline);
    $page->addCssFile(Helper::asset('app.css'));

    $page->addPageFunctionsMenuItem('menu_item_pdm_form', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NAME'), Helper::url('index.php'), Helper::ICON);
    $page->addTemplateFolder(Helper::templateDir());

    $isReady = $applicationService->isEnabled() && count($applicationService->getConfigurationErrors()) === 0;
    $applicants = array();
    $unconfirmed = array();
    $showUnconfirmed = false;
    $days = (int) $pPreferences->config['application']['optin_days'];

    if ($isReady) {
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

    $page->assignSmartyVariable('pdmEnabled', $applicationService->isEnabled());
    $page->assignSmartyVariable('pdmConfigurationErrors', $applicationService->isEnabled() ? $applicationService->getConfigurationErrors() : array());
    $page->assignSmartyVariable('pdmReady', $isReady);
    $page->assignSmartyVariable('pdmApplicants', $applicants);
    $page->assignSmartyVariable('pdmShowUnconfirmed', $showUnconfirmed);
    $page->assignSmartyVariable('pdmUnconfirmed', $unconfirmed);
    $page->assignSmartyVariable('pdmUnconfirmedDesc', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_UNCONFIRMED_APPLICATIONS_DESC', array($days)));
    $page->assignSmartyVariable('pdmEmailLabel', $gProfileFields->getProperty('EMAIL', 'usf_name'));
    $page->assignSmartyVariable('pdmActionForms', $isReady ? createActionForms($urlList) : array());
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
 * @return array<string,array{action:string,token:string}> Ziel und CSRF-Token je Aktion
 * @throws Exception
 */
function createActionForms(string $urlList): array
{
    global $gCurrentSession, $gL10n;

    $forms = array();
    foreach (array('accept', 'refuse', 'delete_unconfirmed') as $mode) {
        $action = SecurityUtils::encodeUrl($urlList, array('mode' => $mode));
        $form = new FormPresenter('adm_pdm_application_' . $mode, 'applications.plugin.declarationofmembership.tpl', $action);
        $form->addInput('user_uuid', '', '', array('property' => FormPresenter::FIELD_HIDDEN));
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

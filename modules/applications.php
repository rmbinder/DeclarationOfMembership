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
 *
 ***********************************************************************************************
 */
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\SecurityUtils;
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
        SecurityUtils::validateCsrfToken((string) ($_POST['adm_csrf_token'] ?? ''));

        if (! $applicationService->isEnabled() || count($applicationService->getConfigurationErrors()) > 0) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_NOT_CONFIGURED');
        }

        $postUserUuid = admFuncVariableIsValid($_POST, 'user_uuid', 'uuid', array('requireValue' => true));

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
                $applicationService->refuseApplicant($user, ! empty($_POST['send_mail']));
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

    if (Helper::isUserAuthorizedForPreferences($pPreferences)) {
        $page->addPageFunctionsMenuItem('menu_item_pdm_preferences', $gL10n->get('SYS_SETTINGS'), Helper::url('preferences.php'), 'bi-gear-fill');
    }
    $page->addPageFunctionsMenuItem('menu_item_pdm_form', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NAME'), Helper::url('index.php'), Helper::ICON);

    $html = '';
    $escape = static function ($value): string {
        return SecurityUtils::encodeHTML((string) $value);
    };
    $formatDate = static function ($value, bool $withTime = false): string {
        global $gSettingsManager;
        if ($value === null || $value === '') {
            return '';
        }
        $date = new \DateTime((string) $value);
        return $date->format($gSettingsManager->getString('system_date') . ($withTime ? ' ' . $gSettingsManager->getString('system_time') : ''));
    };
    $actionForm = static function (string $mode, string $userUuid, string $label, string $icon, string $class, string $confirmText, string $extraHtml = '') use ($urlList, $escape): string {
        global $gCurrentSession;
        return '<form class="pdm-application-action d-flex flex-wrap align-items-center justify-content-md-end gap-2" method="post" action="' . $escape(SecurityUtils::encodeUrl($urlList, array('mode' => $mode))) . '" data-confirm="' . $escape($confirmText) . '">'
            . '<input type="hidden" name="adm_csrf_token" value="' . $escape($gCurrentSession->getCsrfToken()) . '">'
            . '<input type="hidden" name="user_uuid" value="' . $escape($userUuid) . '">'
            . $extraHtml
            . '<button type="submit" class="btn btn-sm ' . $class . '"><i class="bi ' . $icon . ' me-1" aria-hidden="true"></i>' . $label . '</button>'
            . '</form>';
    };

    if (! $applicationService->isEnabled()) {
        $html .= '<div class="alert alert-warning" role="status"><i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_DISABLED') . '</div>';
    } else {
        foreach ($applicationService->getConfigurationErrors() as $error) {
            $html .= '<div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>' . $error . '</div>';
        }
    }

    if ($applicationService->isEnabled() && count($applicationService->getConfigurationErrors()) === 0) {
        // --- offene Anträge ---
        $applicants = $applicationService->getApplicants();

        $html .= '<div class="card admidio-field-group mb-4"><div class="card-header d-flex align-items-center gap-2"><i class="bi bi-person-check" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_OPEN_APPLICATIONS') . ' <span class="badge text-bg-primary rounded-pill">' . count($applicants) . '</span></div><div class="card-body">';

        if (count($applicants) === 0) {
            $html .= '<p class="mb-0">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NO_OPEN_APPLICATIONS') . '</p>';
        } else {
            $refuseMailCheckbox = '<div class="form-check form-check-inline small mb-0 me-0"><input class="form-check-input" type="checkbox" name="send_mail" value="1" checked id="send_mail_%s">'
                . '<label class="form-check-label" for="send_mail_%s">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SEND_REFUSE_MAIL') . '</label></div>';

            $html .= '<div class="table-responsive"><table class="table table-hover align-middle mb-0"><caption class="visually-hidden">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_OPEN_APPLICATIONS') . '</caption><thead><tr>'
                . '<th scope="col">' . $gL10n->get('SYS_NAME') . '</th>'
                . '<th scope="col" class="d-none d-md-table-cell">' . $gProfileFields->getProperty('EMAIL', 'usf_name') . '</th>'
                . '<th scope="col">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_DATE') . '</th>'
                . '<th scope="col"><span class="visually-hidden">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACTIONS') . '</span></th></tr></thead><tbody>';

            foreach ($applicants as $applicant) {
                $name = trim($applicant['last_name'] . ', ' . $applicant['first_name'], ', ');
                $profileUrl = SecurityUtils::encodeUrl(ADMIDIO_URL . FOLDER_MODULES . '/profile/profile.php', array('user_uuid' => $applicant['usr_uuid']));
                $fullName = trim($applicant['first_name'] . ' ' . $applicant['last_name']);

                $html .= '<tr>'
                    . '<th scope="row" class="fw-normal"><a href="' . $escape($profileUrl) . '">' . $escape($name) . '</a>'
                    . '<div class="d-md-none small text-body-secondary text-break">' . $escape($applicant['email']) . '</div></th>'
                    . '<td class="d-none d-md-table-cell text-break">' . $escape($applicant['email']) . '</td>'
                    . '<td>' . $formatDate($applicant['mem_begin'])
                    // lange offene Anträge kennzeichnen: personenbezogene Daten sollen nicht unbegrenzt liegen bleiben
                    . ((string) $applicant['mem_begin'] < date('Y-m-d', strtotime('-90 days'))
                        ? '<div><span class="badge text-bg-warning"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LONG_OPEN') . '</span></div>'
                        : '')
                    . '</td>'
                    . '<td><div class="d-flex flex-column flex-md-row flex-wrap gap-2 justify-content-md-end">'
                    . $actionForm('accept', $applicant['usr_uuid'], $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACCEPT'), 'bi-check-lg', 'btn-primary', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACCEPT_CONFIRM', array($fullName)))
                    . $actionForm('refuse', $applicant['usr_uuid'], $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_REFUSE'), 'bi-x-lg', 'btn-outline-secondary', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_REFUSE_CONFIRM', array($fullName)), sprintf($refuseMailCheckbox, $escape($applicant['usr_uuid']), $escape($applicant['usr_uuid'])))
                    . '</div></td></tr>';
            }
            $html .= '</tbody></table></div>';
        }
        $html .= '</div></div>';

        // --- noch nicht bestätigte Anträge ---
        if ($applicationService->isOptinEnabled() || count($applicationService->getUnconfirmedApplications()) > 0) {
            $unconfirmed = $applicationService->getUnconfirmedApplications();
            $days = (int) $pPreferences->config['application']['optin_days'];

            $html .= '<div class="card admidio-field-group mb-4"><div class="card-header d-flex align-items-center gap-2"><i class="bi bi-hourglass-split" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_UNCONFIRMED_APPLICATIONS') . ' <span class="badge text-bg-secondary rounded-pill">' . count($unconfirmed) . '</span></div><div class="card-body">'
                . '<p class="text-body-secondary small">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_UNCONFIRMED_APPLICATIONS_DESC', array($days)) . '</p>';

            if (count($unconfirmed) === 0) {
                $html .= '<p class="mb-0">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NO_UNCONFIRMED_APPLICATIONS') . '</p>';
            } else {
                $html .= '<div class="table-responsive"><table class="table table-hover align-middle mb-0"><caption class="visually-hidden">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_UNCONFIRMED_APPLICATIONS') . '</caption><thead><tr>'
                    . '<th scope="col">' . $gL10n->get('SYS_NAME') . '</th>'
                    . '<th scope="col" class="d-none d-md-table-cell">' . $gProfileFields->getProperty('EMAIL', 'usf_name') . '</th>'
                    . '<th scope="col" class="d-none d-sm-table-cell">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RECEIVED_ON') . '</th>'
                    . '<th scope="col">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_VALID_UNTIL') . '</th>'
                    . '<th scope="col"><span class="visually-hidden">' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACTIONS') . '</span></th></tr></thead><tbody>';

                foreach ($unconfirmed as $row) {
                    $validUntil = (new \DateTime((string) $row['pda_timestamp']))->add(new \DateInterval('P' . max(1, $days) . 'D'))->format('Y-m-d H:i:s');
                    $fullName = trim($row['first_name'] . ' ' . $row['last_name']);
                    $html .= '<tr>'
                        . '<th scope="row" class="fw-normal">' . $escape(trim($row['last_name'] . ', ' . $row['first_name'], ', '))
                        . '<div class="d-md-none small text-body-secondary text-break">' . $escape($row['email']) . '</div></th>'
                        . '<td class="d-none d-md-table-cell text-break">' . $escape($row['email']) . '</td>'
                        . '<td class="d-none d-sm-table-cell">' . $formatDate($row['pda_timestamp'], true) . '</td>'
                        . '<td>' . $formatDate($validUntil, true) . '</td>'
                        . '<td>'
                        . $actionForm('delete_unconfirmed', $row['usr_uuid'], $gL10n->get('SYS_DELETE'), 'bi-trash', 'btn-outline-danger', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETE_UNCONFIRMED_CONFIRM', array($fullName)))
                        . '</td></tr>';
                }
                $html .= '</tbody></table></div>';
            }
            $html .= '</div></div>';
        }
    }

    $page->addHtml('<div class="pdm-applications">' . $html . '</div>');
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

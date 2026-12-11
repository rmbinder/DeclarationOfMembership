<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Antrag speichern
 *
 * Abgewandelte Fassung von profile_save.php: legt den Antrag als Registrierung von Admidio an oder
 * (mit eigenem Antragsverfahren) als Kontakt ohne Login in der Antragsteller-Rolle.
 *
 * Parameters:
 *
 * mode : (leer) - Antrag aus dem Formular für Besucher
 *        paper  - Papierantrag, von einem Genehmiger erfasst (sofort bestätigt, ohne Mails an den Antragsteller)
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\StringUtils;
use Admidio\UI\Presenter\PagePresenter;
use Admidio\Users\Entity\User;
use Admidio\Users\Entity\UserRegistration;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;
use AdmidioPlugin\DeclarationOfMembership\Service\FormValidation;
use AdmidioPlugin\DeclarationOfMembership\Service\RecordService;
use AdmidioPlugin\DeclarationOfMembership\Service\SpamProtection;

try {
    require_once(__DIR__ . '/../../../system/common.php');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        admRedirect(Helper::url('index.php'));
        // => EXIT
    }

    $paperMode = ($_GET['mode'] ?? '') === 'paper';

    // das Formular muss in dieser Sitzung ausgegeben worden sein (prüft das CSRF-Token)
    $formObject = $gCurrentSession->getFormObject((string) ($_POST['adm_csrf_token'] ?? ''));
    if ($formObject->getId() !== ($paperMode ? 'adm_declaration_of_membership_paper_form' : 'adm_declaration_of_membership_form')) {
        throw new Exception('SYS_INVALID_PAGE_VIEW');
    }

    $pPreferences = Helper::config();
    $config = $pPreferences->config;

    $spamProtection = new SpamProtection($pPreferences);
    if ($paperMode) {
        // Papierantrag: nur angemeldete Genehmiger bei aktivem Antragsverfahren
        if (!(new ApplicationService($pPreferences))->isEnabled() || !ApplicationService::isUserAuthorizedForApplications($pPreferences)) {
            throw new Exception('SYS_NO_RIGHTS');
        }
    } else {
        // Schutz vor Bots (Honeypot, Mindestzeit, ALTCHA) vor allen weiteren Prüfungen
        $spamProtection->check($_POST);
    }

    // Eingaben für die Rückkehr zum Formular nach einem Fehler merken
    // (ohne Sicherheitsfelder; gilt nur kurz, siehe index.php)
    $_SESSION['pdm_profile_request'] = array_diff_key($_POST, array_flip(array('adm_csrf_token', 'MAX_FILE_SIZE', SpamProtection::ALTCHA_FIELD, SpamProtection::HONEYPOT_FIELD)));
    $_SESSION['pdm_profile_request_time'] = time();

    $headline = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_COMPLETE_ENTRY');
    $applicationService = new ApplicationService($pPreferences);

    $user = $applicationService->isEnabled()
        ? new User($gDb, $gProfileFields)                 // eigenes Antragsverfahren: Kontakt ohne Login
        : new UserRegistration($gDb, $gProfileFields);    // ohne Antragsverfahren: Registrierung von Admidio

    $displayed = array_map('intval', (array) $config['fields']['profile_fields']);

    foreach ($gProfileFields->getProfileFields() as $field) {
        $postId = 'usf-' . $field->getValue('usf_id');
        if (!in_array((int) $field->getValue('usf_id'), $displayed, true)) {
            continue;
        }

        // Pflichtfelder auch auf dem Server prüfen; eine nicht angehakte Checkbox gilt als leer
        if (Helper::isRequiredFormField($pPreferences, $field)) {
            $postValue = $_POST[$postId] ?? '';
            if ((is_array($postValue) && count(array_filter($postValue, 'strlen')) === 0)
                || (!is_array($postValue) && trim((string) $postValue) === '')
                || ($field->getValue('usf_type') === 'CHECKBOX' && (string) $postValue !== '1')) {
                throw new Exception('SYS_FIELD_EMPTY', array($field->getValue('usf_name')));
            }
        }

        if (isset($_POST[$postId])) {
            $postValue = $_POST[$postId];
            if (is_array($postValue)) {
                // Mehrfachauswahl: nur angebotene Werte übernehmen
                $postValue = implode(',', array_map(static fn($v): string => StringUtils::strStripTags((string) $v), $postValue));
            } else {
                $postValue = StringUtils::strStripTags((string) $postValue);
            }
            $fieldValue = Helper::normalizeValue($field, $postValue);

            if (Helper::isIbanField($field) && $fieldValue !== '') {
                if (!Helper::isValidIbanChecksum($fieldValue)) {
                    throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_IBAN_INVALID', array($field->getValue('usf_name')));
                }
                // bevorzugt in Vierergruppen speichern; lässt der reguläre Ausdruck des Feldes das nicht zu, ohne Leerzeichen
                try {
                    $returnCode = $user->setValue($field->getValue('usf_name_intern'), Helper::formatIban($fieldValue));
                } catch (Exception $e) {
                    $returnCode = $user->setValue($field->getValue('usf_name_intern'), $fieldValue);
                }
            } else {
                $returnCode = $user->setValue($field->getValue('usf_name_intern'), $fieldValue);
            }

            if (!$returnCode) {
                switch ($field->getValue('usf_type')) {
                    case 'CHECKBOX':
                        throw new Exception('SYS_FIELD_INVALID_INPUT', array($field->getValue('usf_name')));
                    case 'DATE':
                        throw new Exception('SYS_DATE_INVALID', array($field->getValue('usf_name'), $gSettingsManager->getString('system_date')));
                    case 'EMAIL':
                        throw new Exception('SYS_EMAIL_INVALID', array($field->getValue('usf_name')));
                    case 'NUMBER':
                    case 'DECIMAL':
                        throw new Exception('SYS_FIELD_NUMERIC', array($field->getValue('usf_name')));
                    case 'PHONE':
                        throw new Exception('SYS_PHONE_INVALID_CHAR', array($field->getValue('usf_name')));
                    case 'URL':
                        throw new Exception('SYS_URL_INVALID_CHAR', array($field->getValue('usf_name')));
                }
            }
        } elseif ($field->getValue('usf_type') === 'CHECKBOX') {
            // Checkboxen übergeben ohne Haken keinen Wert
            $user->setValue($field->getValue('usf_name_intern'), '0');
        }
    }

    // Anmeldename nur prüfen und speichern, wenn er abgefragt wurde
    // (im eigenen Antragsverfahren erhalten Antragsteller keinen Anmeldenamen und damit keinen Login)
    if (!$applicationService->isEnabled()) {
        if ($config['usr_login_name']['displayed']) {
            $loginName = trim((string) ($_POST['usr_login_name'] ?? ''));
            if ($config['usr_login_name']['required'] && $loginName === '') {
                throw new Exception('SYS_FIELD_EMPTY', array($gL10n->get('SYS_USERNAME')));
            }
            if ($loginName !== '') {
                $exists = (int) $gDb->queryPrepared(
                    'SELECT COUNT(*) FROM ' . TBL_USERS . ' WHERE LOWER(usr_login_name) = LOWER(?)',
                    array($loginName)
                )->fetchColumn() > 0;
                if ($exists) {
                    throw new Exception('SYS_LOGIN_NAME_EXIST');
                }
                if (!$user->setValue('usr_login_name', $loginName)) {
                    throw new Exception('SYS_FIELD_INVALID_CHAR', array($gL10n->get('SYS_USERNAME')));
                }
            }
        } elseif ($config['options']['auto_login_name']) {
            // zufälliger Anmeldename; zur Sicherheit auf Eindeutigkeit prüfen
            do {
                $autoLoginName = bin2hex(random_bytes(10));
                $exists = (int) $gDb->queryPrepared(
                    'SELECT COUNT(*) FROM ' . TBL_USERS . ' WHERE usr_login_name = ?',
                    array($autoLoginName)
                )->fetchColumn() > 0;
            } while ($exists);
            $user->setValue('usr_login_name', $autoLoginName);
        }
    }

    // Bildcaptcha von Admidio prüfen (wenn nicht ALTCHA verwendet wird)
    if (!$paperMode && !$spamProtection->isAltchaEnabled() && $gSettingsManager->getBool('captcha_enabled')) {
        FormValidation::checkCaptcha((string) ($_POST['adm_captcha_code'] ?? ''));
    }

    /* ------------------------------------------------------------ */
    // Daten speichern
    /* ------------------------------------------------------------ */
    $optinPending = false;

    if ($paperMode) {
        // Datum der Unterschrift: Pflicht, gültig und nicht in der Zukunft
        $signedDate = \DateTime::createFromFormat('!Y-m-d', trim((string) ($_POST['pdm_signed_date'] ?? '')));
        if ($signedDate === false || $signedDate->format('Y-m-d') !== trim((string) $_POST['pdm_signed_date'])) {
            throw new Exception('SYS_DATE_INVALID', array($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SIGNED_DATE'), 'YYYY-MM-DD'));
        }
        if ($signedDate->format('Y-m-d') > DATE_NOW) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_SIGNED_DATE_FUTURE');
        }

        $file = RecordService::storeUpload($pPreferences);
        try {
            $applicationService->createPaperApplication($user, $signedDate->format('Y-m-d'), $file);
        } catch (\Throwable $e) {
            RecordService::deleteFile($file['name'] ?? null);
            throw $e;
        }
        unset($_SESSION['pdm_profile_request'], $_SESSION['pdm_profile_request_time']);

        $gMessage->setForwardUrl(Helper::url('applications.php'), 2000);
        $gMessage->show($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PAPER_APPLICATION_SAVED',
            array(trim($user->getValue('FIRST_NAME') . ' ' . $user->getValue('LAST_NAME')))));
        // => EXIT
    }

    if ($applicationService->isEnabled()) {
        $optinPending = $applicationService->createApplication($user);
    } else {
        $gDb->startTransaction();
        $user->save();
        $gDb->endTransaction();
        $user->notifyAuthorizedMembers();
    }

    // ALTCHA-Lösung und Formular gelten nur für einen gespeicherten Antrag
    $spamProtection->markUsed();
    unset($_SESSION['pdm_profile_request'], $_SESSION['pdm_profile_request_time']);

    // beim Opt-in wird die automatische Antwortmail erst nach der Bestätigung gesendet
    if (!$optinPending) {
        Helper::sendAutoreplyMail($pPreferences, $user);
    }

    if ($config['options']['kiosk_mode']) {
        $gMessage->setForwardUrl(Helper::url('index.php'), 2000);
        $gMessage->show($gL10n->get('SYS_SAVE_DATA'));
        // => EXIT
    }

    $savedText = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SAVED');
    if ($applicationService->isEnabled()) {
        $custom = (string) ($config['application_texts']['saved_page'] ?? '');
        $savedText = trim(strip_tags($custom)) !== ''
            ? $custom
            : ($optinPending ? ApplicationService::getDefaultText('saved_page_optin') : $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SAVED'));
        $savedText = StringUtils::strMultiReplace($savedText, array_map(
            static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'),
            ApplicationService::getDefaultReplaces($user)
        ));
    }

    $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership_saved', $headline);
    $gNavigation->addUrl(CURRENT_URL, $headline);
    $page->addTemplateFolder(Helper::templateDir());
    $page->addCssFile(Helper::asset('app.css'));
    $page->assignSmartyVariable('pdmSavedText', $savedText);
    $page->assignSmartyVariable('pdmExitUrl', $gHomepage);
    $page->assignSmartyVariable('pdmContinueUrl', Helper::url('index.php'));
    $page->addTemplateFile('save.exit.or.continue.plugin.declarationofmembership.tpl');
    $page->show();
} catch (Throwable $e) {
    handleException($e);
}

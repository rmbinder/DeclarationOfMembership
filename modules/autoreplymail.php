<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – automatische Antwortmail an neue Antragsteller bearbeiten
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 *
 * Parameters:
 *
 * mode : edit - (Default) Betreff und Text bearbeiten
 *        save - Betreff und Text speichern (POST, Antwort als JSON)
 ***********************************************************************************************
 */
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\DeclarationOfMembership\Helper;

$getMode = 'edit';

try {
    require_once(__DIR__ . '/../../../system/common.php');
    require(__DIR__ . '/../../../system/login_valid.php');

    $pPreferences = Helper::config();
    if (!Helper::isUserAuthorizedForPreferences($pPreferences)) {
        throw new Exception('SYS_NO_RIGHTS');
    }

    $getMode = admFuncVariableIsValid($_GET, 'mode', 'string', array(
        'defaultValue' => 'edit',
        'validValues' => array('edit', 'save')
    ));

    switch ($getMode) {
        case 'edit':
            $headline = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_AUTOREPLYMAIL');
            $gNavigation->addUrl(CURRENT_URL, $headline);

            $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership_autoreplymail', $headline);
            $page->addTemplateFolder(Helper::templateDir());

            $form = new FormPresenter(
                'adm_declaration_of_membership_autoreply_form',
                'edit.text.plugin.declarationofmembership.tpl',
                SecurityUtils::encodeUrl(Helper::url('autoreplymail.php'), array('mode' => 'save')),
                $page
            );
            $form->addInput('msg_subject', $gL10n->get('SYS_SUBJECT'), (string) $pPreferences->config['emailnotification']['msg_subject'], array(
                'maxLength' => 77,
                'property' => FormPresenter::FIELD_REQUIRED
            ));
            $form->addEditor('msg_body', $gL10n->get('SYS_TEXT'), (string) $pPreferences->config['emailnotification']['msg_body'], array(
                'toolbar' => 'AdmidioNoMedia',
                'property' => FormPresenter::FIELD_REQUIRED
            ));
            $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg'));

            $page->assignSmartyVariable('pdmTextDescription', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_AUTOREPLYMAIL_DESC'));
            $page->assignSmartyVariable('pdmTextInfo', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_AUTOREPLYMAIL_INFO'));
            $form->addToHtmlPage();
            $gCurrentSession->addFormObject($form);
            $page->show();
            break;

        case 'save':
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                throw new Exception('SYS_INVALID_PAGE_VIEW');
            }
            $textForm = $gCurrentSession->getFormObject((string) ($_POST['adm_csrf_token'] ?? ''));
            $formValues = $textForm->validate($_POST);

            $pPreferences->config['emailnotification']['msg_subject'] = (string) ($formValues['msg_subject'] ?? '');
            $pPreferences->config['emailnotification']['msg_body'] = (string) ($formValues['msg_body'] ?? '');
            $pPreferences->save();

            $gNavigation->deleteLastUrl();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('status' => 'success', 'message' => $gL10n->get('SYS_SAVE_DATA'), 'url' => $gNavigation->getUrl()));
            break;
    }
} catch (Throwable $e) {
    if ($getMode === 'save') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('status' => 'error', 'message' => $e->getMessage()));
    } else {
        $gMessage->show($e->getMessage());
    }
}

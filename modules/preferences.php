<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Einstellungen
 *
 * Administratoren finden die Einstellungen unter Einstellungen → Erweiterungen. Diese Seite zeigt
 * dieselben Karten für Rollen, die unter „Rollen und Berechtigungen“ freigegeben sind, und speichert die
 * Formulare beider Wege.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 *
 * Parameters:
 *
 * mode  : html - (Default) Seite mit allen Karten
 *         save - ein Formular speichern (Antwort als JSON)
 *         card - Karte „Pflichtfelder und Infotexte“ neu ausgeben (HTML)
 * panel : Name des Formulars beim Speichern (siehe PreferencesService::PANELS)
 ***********************************************************************************************
 */
use Admidio\Infrastructure\Exception;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Presenter\PreferencesPresenter;
use AdmidioPlugin\DeclarationOfMembership\Service\PreferencesService;

$getMode = 'html';

try {
    require_once(__DIR__ . '/../../../system/common.php');
    require(__DIR__ . '/../../../system/login_valid.php');

    $getMode = admFuncVariableIsValid($_GET, 'mode', 'string', array(
        'defaultValue' => 'html',
        'validValues' => array('html', 'save', 'card')
    ));

    if (!Helper::isUserAuthorizedForPreferences()) {
        throw new Exception('SYS_NO_RIGHTS');
    }

    switch ($getMode) {
        case 'html':
            $headline = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NAME') . ' – ' . $gL10n->get('SYS_SETTINGS');
            $gNavigation->addUrl(CURRENT_URL, $headline);

            $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership_preferences', $headline);
            $page->addTemplateFolder(Helper::templateDir());
            $page->addCssFile(Helper::asset('app.css'));
            // die Formulare werden ohne Seite erzeugt (wie im Bereich der Einstellungen); deshalb Select2 hier laden
            $page->addCssFile(ADMIDIO_URL . FOLDER_LIBS . '/select2/css/select2.css');
            $page->addCssFile(ADMIDIO_URL . FOLDER_LIBS . '/select2-bootstrap-theme/select2-bootstrap-5-theme.css');
            $page->addJavascriptFile(ADMIDIO_URL . FOLDER_LIBS . '/select2/js/select2.js');
            $page->addJavascriptFile(ADMIDIO_URL . FOLDER_LIBS . '/select2/js/i18n/' . $gL10n->getLanguageLibs() . '.js');
            $page->addHtml((new PreferencesPresenter($page))->createCards());
            $page->addJavascript('
                $(document).on("submit", "form[id^=\"' . PreferencesPresenter::FORM_PREFIX . '\"]", formSubmit);',
                true
            );
            $page->show();
            break;

        case 'card':
            // Karte „Pflichtfelder und Infotexte“ neu ausgeben, nachdem die Anzeigefelder gespeichert wurden
            $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership_card', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NAME'));
            $page->addTemplateFolder(Helper::templateDir());
            header('Content-Type: text/html; charset=utf-8');
            echo (new PreferencesPresenter($page))->createRequiredFieldsForm();
            break;

        case 'save':
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                throw new Exception('SYS_INVALID_PAGE_VIEW');
            }
            $getPanel = admFuncVariableIsValid($_GET, 'panel', 'string', array(
                'requireValue' => true,
                'validValues' => PreferencesService::PANELS
            ));
            $message = (new PreferencesService())->save($getPanel, $_POST);

            Helper::sendJson(array('status' => 'success', 'message' => $message));
            break;
    }
} catch (Throwable $e) {
    if ($getMode === 'save') {
        Helper::sendJson(array('status' => 'error', 'message' => $e->getMessage()));
    } else {
        $gMessage->show($e->getMessage());
    }
}

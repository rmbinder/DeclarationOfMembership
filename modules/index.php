<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Formular der Beitrittserklärung
 *
 * Aufruf: plugins/declarationofmembership/modules/index.php (Menüeintrag, den Admidio beim
 * Installieren anlegt). Die Seite ist auch ohne Anmeldung erreichbar.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use Admidio\Infrastructure\Language;
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use Admidio\Users\Entity\User;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;
use AdmidioPlugin\DeclarationOfMembership\Service\SpamProtection;

try {
    require_once(__DIR__ . '/../../../system/common.php');

    $pPreferences = Helper::config();
    Helper::switchToRegistrationOrganization($pPreferences);
    // nach dem Umschalten gilt die Konfiguration der Organisation der Beitrittserklärung
    $pPreferences = Helper::config();

    $applicationService = new ApplicationService($pPreferences);
    $config = $pPreferences->config;
    $user = new User($gDb, $gProfileFields);
    $headline = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NAME');

    // Rückkehr von der Speicherseite nach einem Eingabefehler: Felder mit den vorherigen Werten füllen.
    // Die Werte gelten nur zehn Minuten. Im Kiosk-Modus teilen sich mehrere Personen ein Gerät: dort nur zwei
    // Minuten und nie die IBAN, damit die nächste Person keine fremden Bankdaten sieht.
    $kioskMode = !empty($config['options']['kiosk_mode']);
    $requestAge = time() - (int) ($_SESSION['pdm_profile_request_time'] ?? 0);
    if (isset($_SESSION['pdm_profile_request']) && is_array($_SESSION['pdm_profile_request'])
        && $requestAge <= ($kioskMode ? 120 : 600)) {
        $user->noValueCheck();
        foreach ($gProfileFields->getProfileFields() as $field) {
            $postId = 'usf-' . $field->getValue('usf_id');
            if ($kioskMode && Helper::isIbanField($field)) {
                continue;
            }
            if (isset($_SESSION['pdm_profile_request'][$postId]) && !is_array($_SESSION['pdm_profile_request'][$postId])) {
                $user->setProfileFieldsValue((string) $field->getValue('usf_name_intern'), (string) $_SESSION['pdm_profile_request'][$postId], false);
            }
        }
    }
    unset($_SESSION['pdm_profile_request'], $_SESSION['pdm_profile_request_time']);

    $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership', $headline);
    $gNavigation->addStartUrl(CURRENT_URL, $headline, Helper::ICON);
    $page->addTemplateFolder(Helper::templateDir());
    $page->addCssFile(Helper::asset('app.css'));

    if ($applicationService->isEnabled() && ApplicationService::isUserAuthorizedForApplications($pPreferences)) {
        $page->addPageFunctionsMenuItem(
            'menu_item_pdm_applications',
            $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATIONS'),
            Helper::url('applications.php'),
            'bi-person-check',
            '',
            count($applicationService->getApplicants())
        );
    }

    $form = new FormPresenter(
        'adm_declaration_of_membership_form',
        'main.view.plugin.declarationofmembership.tpl',
        Helper::url('save.php'),
        $page
    );

    // ****************************************************************************
    // Alle Kategorien und Profilfelder durchlaufen
    // ****************************************************************************
    $displayed = array_map('intval', (array) $config['fields']['profile_fields']);
    $categories = array();
    $findFields = false;
    // Zweck der Eingabefelder für das automatische Ausfüllen (Barrierefreiheit, WCAG 1.3.5)
    $autocompleteMap = array();

    foreach ($gProfileFields->getProfileFields() as $field) {
        $usfId = (int) $field->getValue('usf_id');
        $catId = (int) $field->getValue('cat_id');
        $usfNameIntern = (string) $field->getValue('usf_name_intern');
        $category = (string) $field->getValue('cat_name');
        $show = in_array($usfId, $displayed, true);
        $loginHere = $field->getValue('cat_name_intern') === 'BASIC_DATA' && $config['usr_login_name']['displayed'] && !$applicationService->isEnabled();

        if (!$show && !($loginHere && !isset($categories[$catId]))) {
            continue;
        }

        if (!isset($categories[$catId])) {
            $categories[$catId] = array(
                'name' => $category,
                'pre' => Helper::createHtml($config['cat_texts'][$catId . '_pretext'] ?? ''),
                'post' => Helper::createHtml($config['cat_texts'][$catId . '_posttext'] ?? ''),
                'fields' => array()
            );

            // Anmeldename (nur ohne eigenes Antragsverfahren) am Anfang der Stammdaten
            if ($loginHere) {
                $loginText = Helper::createHtml($config['usr_login_name']['fieldtext'] ?? '');
                $form->addInput('usr_login_name', $gL10n->get('SYS_USERNAME'), '', array(
                    'maxLength' => 254,
                    'helpTextId' => $loginText,
                    'property' => $config['usr_login_name']['required'] ? FormPresenter::FIELD_REQUIRED : FormPresenter::FIELD_DEFAULT
                ));
                $autocompleteMap['usr_login_name'] = 'username';
                $categories[$catId]['fields'][] = array('id' => 'usr_login_name');
            }
        }
        if (!$show) {
            continue;
        }
        $findFields = true;

        $fieldProperty = Helper::isRequiredFormField($pPreferences, $field) ? FormPresenter::FIELD_REQUIRED : FormPresenter::FIELD_DEFAULT;
        // Hilfetext unter dem Feld: der Infotext aus den Einstellungen („Pflichtfelder und Infotexte“) ist für
        // dieses Formular geschrieben und ersetzt deshalb die Beschreibung des Profilfelds; ohne Infotext
        // erscheint die Beschreibung. So steht unter jedem Feld höchstens ein Text.
        $helpId = Helper::createHtml($config['field_texts'][$usfId . '_fieldtext'] ?? '');
        if ($helpId === '' && (string) $gProfileFields->getProperty($usfNameIntern, 'usf_description') !== '') {
            $helpId = (string) $gProfileFields->getProperty($usfNameIntern, 'usf_description');
            if (Language::isTranslationStringId($helpId)) {
                $helpId = array($helpId, array($gProfileFields->getProperty($usfNameIntern, 'usf_name')));
            }
        }
        $icon = (string) $gProfileFields->getProperty($usfNameIntern, 'usf_icon', 'database');
        $options = array(
            'property' => $fieldProperty,
            'helpTextId' => $helpId,
            'icon' => $icon !== '' ? (str_starts_with($icon, 'bi-') ? $icon : 'bi-' . $icon) : ''
        );
        $postId = 'usf-' . $usfId;
        $type = (string) $gProfileFields->getProperty($usfNameIntern, 'usf_type');

        if ($type === 'CHECKBOX') {
            $form->addCheckbox($postId, (string) $gProfileFields->getProperty($usfNameIntern, 'usf_name'), (bool) $user->getValue($usfNameIntern), $options);
        } elseif ($type === 'DROPDOWN' || $type === 'DROPDOWN_MULTISELECT' || $usfNameIntern === 'COUNTRY') {
            if ($usfNameIntern === 'COUNTRY') {
                $arrOptions = $gL10n->getCountries();
                $defaultValue = (string) $user->getValue($usfNameIntern, 'database') !== ''
                    ? $user->getValue($usfNameIntern, 'database')
                    : ($gSettingsManager->getString('default_country') !== '' ? $gSettingsManager->getString('default_country') : null);
            } else {
                $arrOptions = $gProfileFields->getProperty($usfNameIntern, 'ufo_usf_options', '', false);
                $defaultValue = $user->getValue($usfNameIntern, 'database');
                if ($type === 'DROPDOWN_MULTISELECT') {
                    $defaultValue = ($defaultValue !== '') ? explode(',', (string) $defaultValue) : array();
                }
            }
            $form->addSelectBox($postId, (string) $gProfileFields->getProperty($usfNameIntern, 'usf_name'), $arrOptions, array_merge($options, array(
                'defaultValue' => $defaultValue,
                'multiselect' => $type === 'DROPDOWN_MULTISELECT',
                'maximumSelectionNumber' => $type === 'DROPDOWN_MULTISELECT' ? count($arrOptions) : 0
            )));
        } elseif ($type === 'RADIO_BUTTON') {
            $form->addRadioButton($postId, (string) $gProfileFields->getProperty($usfNameIntern, 'usf_name'), $gProfileFields->getProperty($usfNameIntern, 'ufo_usf_options', 'html', false), array_merge($options, array(
                'defaultValue' => (int) $user->getValue($usfNameIntern, 'database'),
                'showNoValueButton' => $fieldProperty !== FormPresenter::FIELD_REQUIRED
            )));
        } elseif ($type === 'TEXT_BIG') {
            $form->addMultilineTextInput($postId, (string) $gProfileFields->getProperty($usfNameIntern, 'usf_name'), (string) $user->getValue($usfNameIntern), 3, array_merge($options, array(
                'maxLength' => 4000
            )));
        } else {
            $fieldType = 'text';
            $maxlength = '100';
            $autocomplete = array('FIRST_NAME' => 'given-name', 'LAST_NAME' => 'family-name', 'STREET' => 'street-address',
                'POSTCODE' => 'postal-code', 'CITY' => 'address-level2', 'PHONE' => 'tel', 'MOBILE' => 'tel', 'EMAIL' => 'email')[$usfNameIntern] ?? '';
            if ($type === 'DATE') {
                $fieldType = 'date';
                $maxlength = '10';
                if ($usfNameIntern === 'BIRTHDAY') {
                    $autocomplete = 'bday';
                }
            } elseif ($type === 'EMAIL') {
                $fieldType = 'email';
                $maxlength = '254';
            } elseif ($type === 'URL') {
                $maxlength = '2000';
            } elseif ($type === 'NUMBER') {
                $fieldType = 'number';
                $maxlength = array(0, 9999999999, 1);
            } elseif ($type === 'PHONE') {
                $fieldType = 'tel';
            } elseif ($gProfileFields->getProperty($usfNameIntern, 'cat_name_intern') === 'SOCIAL_NETWORKS') {
                $maxlength = '255';
            }
            $inputOptions = array_merge($options, array('type' => $fieldType, 'maxLength' => $maxlength));
            if (Helper::isIbanField($field)) {
                $autocomplete = 'off';
                $inputOptions['class'] = 'text-uppercase';
            }
            if ($autocomplete !== '') {
                $autocompleteMap[$postId] = $autocomplete;
            }
            $form->addInput($postId, (string) $gProfileFields->getProperty($usfNameIntern, 'usf_name'), (string) $user->getValue($usfNameIntern), $inputOptions);
        }

        $categories[$catId]['fields'][] = array('id' => $postId);
    }

    $spamProtection = new SpamProtection($pPreferences);
    $spamHtml = '';

    if ($findFields) {
        // Schutz vor Bots: entweder unsichtbares ALTCHA oder das Bildcaptcha von Admidio (wenn dort aktiviert)
        if (!$spamProtection->isAltchaEnabled() && $gSettingsManager->getBool('captcha_enabled')) {
            $form->addCaptcha('adm_captcha_code');
        }
        // Honeypot und Mindestzeit werden immer verwendet
        $spamProtection->startForm();
        $spamHtml = $spamProtection->getFormHtml();
        if ($spamProtection->isAltchaEnabled()) {
            $page->addJavascriptFile(Helper::asset('altcha/altcha.i18n.umd.min.js'));
        }
        $page->addJavascript($spamProtection->getFormJavascript(), true);
        $form->addSubmitButton('adm_button_save', $gL10n->get('SYS_SEND'), array('icon' => 'bi-send'));
    }

    // Kiosk-Modus: der Browser soll auf dem gemeinsamen Gerät nichts für die nächste Person speichern
    if ($kioskMode) {
        $autocompleteMap = array_fill_keys(array_keys($autocompleteMap), 'off');
        $page->addJavascript('
            (function () {
                var form = document.getElementById("adm_declaration_of_membership_form");
                if (form) {
                    form.setAttribute("autocomplete", "off");
                    form.querySelectorAll("input, textarea, select").forEach(function (el) { el.setAttribute("autocomplete", "off"); });
                }
            })();', true);
    }

    if (count($autocompleteMap) > 0) {
        $page->addJavascript('
            (function (map) {
                Object.keys(map).forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) { el.setAttribute("autocomplete", map[id]); }
                });
            })(' . json_encode($autocompleteMap) . ');', true);
    }

    $page->assignSmartyVariable('pdmCategories', $categories);
    $page->assignSmartyVariable('pdmPretext', Helper::createHtml($config['main_texts']['main_pretext'] ?? ''));
    $page->assignSmartyVariable('pdmPosttext', Helper::createHtml($config['main_texts']['main_posttext'] ?? ''));
    $page->assignSmartyVariable('pdmSpamProtectionHtml', $spamHtml);
    $page->assignSmartyVariable('pdmHasFields', $findFields);
    $page->assignSmartyVariable('pdmIsAuthorized', Helper::isUserAuthorizedForPreferences($pPreferences));
    $page->assignSmartyVariable('pdmPreferencesUrl', Helper::url('preferences.php'));

    // normales Absenden (kein AJAX): die Speicherseite zeigt eine eigene Seite an
    $form->addToHtmlPage(false);
    $gCurrentSession->addFormObject($form);

    $page->show();
} catch (Throwable $e) {
    handleException($e);
}

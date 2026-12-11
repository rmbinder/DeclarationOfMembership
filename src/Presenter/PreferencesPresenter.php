<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Formulare der Einstellungen
 *
 * Die Einstellungen erscheinen in Admidio 6 unter Einstellungen → Erweiterungen als eigener
 * Bereich mit mehreren Karten. Dieselben Karten zeigt die Seite modules/preferences.php für
 * Rollen, die unter „Rollen und Berechtigungen“ zusätzlich zu den Administratoren freigegeben sind.
 *
 * Die Karten sind nach Zweck gebündelt: Formular und Felder, Antragsverfahren, Rollen und Berechtigungen,
 * Papieranträge, Löschfristen und Protokoll.
 *
 * Jedes Formular hat eine ID, die mit „adm_preferences_form_“ beginnt: Die Einstellungsseite von
 * Admidio sendet solche Formulare per AJAX ab und zeigt die Antwort im Formular an.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\DeclarationOfMembership\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\UI\Presenter\FormPresenter;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;
use AdmidioPlugin\DeclarationOfMembership\Service\DeletionLogService;
use AdmidioPlugin\DeclarationOfMembership\Service\RecordService;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

final class PreferencesPresenter
{
    /** Präfix der Formular-IDs (siehe Kopfkommentar) */
    public const FORM_PREFIX = 'adm_preferences_form_pdm_';

    private PagePresenter $page;

    private ConfigTable $pPreferences;

    /**
     * @param PagePresenter $page Seite, in die die Formulare eingefügt werden (Einstellungen von Admidio
     *                            oder modules/preferences.php)
     */
    public function __construct(PagePresenter $page)
    {
        $this->page = $page;
        $this->pPreferences = Helper::config();
    }

    /**
     * Inhalt des Bereichs unter Einstellungen → Erweiterungen (Callback für PluginPanel)
     *
     * @param PagePresenter $presenter Die Einstellungsseite von Admidio
     * @throws Exception
     */
    public static function createPanel(PagePresenter $presenter): string
    {
        return (new self($presenter))->createCards();
    }

    /**
     * Alle Karten der Einstellungen
     *
     * @throws Exception
     */
    public function createCards(): string
    {
        global $gL10n, $gCurrentOrganization;

        $groups = array(
            array('title' => 'PLG_DECLARATION_OF_MEMBERSHIP_PREF_GROUP_FORM', 'icon' => 'bi-ui-checks', 'cards' => array(
                array('id' => 'displayed_fields', 'icon' => 'bi-ui-checks', 'title' => 'PLG_DECLARATION_OF_MEMBERSHIP_DISPLAYED_FIELDS',
                    'desc' => 'PLG_DECLARATION_OF_MEMBERSHIP_DISPLAYED_FIELDS_DESC', 'html' => $this->createDisplayedFieldsForm()),
                array('id' => 'required_fields', 'icon' => 'bi-asterisk', 'title' => 'PLG_DECLARATION_OF_MEMBERSHIP_REQUIRED_FIELDS',
                    'desc' => 'PLG_DECLARATION_OF_MEMBERSHIP_REQUIRED_FIELDS_DESC', 'html' => $this->createRequiredFieldsForm()),
                array('id' => 'options', 'icon' => 'bi-gear', 'title' => 'PLG_DECLARATION_OF_MEMBERSHIP_FORM_OPTIONS',
                    'desc' => '', 'html' => $this->createOptionsForm()),
                array('id' => 'autoreply_mail', 'icon' => 'bi-envelope-arrow-down', 'title' => 'PLG_DECLARATION_OF_MEMBERSHIP_AUTOREPLYMAIL',
                    'desc' => '', 'html' => $this->createAutoReplyMailForm())
            )),
            array('title' => 'PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_PROCEDURE', 'icon' => 'bi-person-check', 'cards' => array(
                array('id' => 'application', 'icon' => 'bi-person-check', 'title' => 'PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_PROCEDURE',
                    'desc' => '', 'html' => $this->createApplicationForm()),
                array('id' => 'organization', 'icon' => 'bi-building', 'title' => 'PLG_DECLARATION_OF_MEMBERSHIP_REGISTRATION_ORG',
                    'desc' => 'PLG_DECLARATION_OF_MEMBERSHIP_REGISTRATION_ORG_CARD_DESC', 'html' => $this->createOrganizationForm())
            )),
            array('title' => 'PLG_DECLARATION_OF_MEMBERSHIP_ROLES_PERMISSIONS', 'icon' => 'bi-people', 'cards' => array(
                array('id' => 'roles', 'icon' => 'bi-people', 'title' => 'PLG_DECLARATION_OF_MEMBERSHIP_ROLES_PERMISSIONS',
                    'desc' => 'PLG_DECLARATION_OF_MEMBERSHIP_ROLES_PERMISSIONS_DESC', 'html' => $this->createRolesForm())
            )),
            array('title' => 'PLG_DECLARATION_OF_MEMBERSHIP_RECORDS', 'icon' => 'bi-archive', 'cards' => array(
                array('id' => 'records', 'icon' => 'bi-archive', 'title' => 'PLG_DECLARATION_OF_MEMBERSHIP_RECORDS',
                    'desc' => 'PLG_DECLARATION_OF_MEMBERSHIP_RECORDS_DESC', 'html' => $this->createRecordsForm())
            )),
            array('title' => '', 'icon' => '', 'cards' => array(
                array('id' => 'informations', 'icon' => 'bi-info-circle', 'title' => 'SYS_INFORMATIONS',
                    'desc' => '', 'html' => $this->createInformationsForm())
            ))
        );

        foreach ($groups as $index => &$group) {
            $group['id'] = 'pdm_group_' . $index;
            $group['title'] = $group['title'] !== '' ? $gL10n->get($group['title']) : '';
            // eine Gruppe mit nur einer Karte trägt ihren Namen schon im Kartenkopf
            $group['showHeading'] = $group['title'] !== '' && count($group['cards']) > 1;
            foreach ($group['cards'] as &$card) {
                $card['title'] = $gL10n->get($card['title']);
                $card['desc'] = $card['desc'] !== '' ? $gL10n->get($card['desc'], $card['descParams'] ?? array()) : '';
            }
            unset($card);
        }
        unset($group);

        return $this->render('preferences.cards.plugin.declarationofmembership.tpl', array(
            'pdmGroups' => $groups,
            // alle Karten gelten für die aktuelle Organisation, nur die Organisation für Besucher für alle
            'pdmOrgNote' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PREF_CURRENT_ORG_NOTE', array((string) $gCurrentOrganization->getValue('org_longname'))),
            'pdmFormUrl' => Helper::url('index.php'),
            'pdmRequiredFieldsUrl' => Helper::url('preferences.php', array('mode' => 'card'))
        ));
    }

    /**
     * Neues Formular, das an modules/preferences.php gesendet wird
     */
    private function newForm(string $id, string $panel): FormPresenter
    {
        return new FormPresenter(
            self::FORM_PREFIX . $id,
            '',
            Helper::url('preferences.php', array('mode' => 'save', 'panel' => $panel)),
            null,
            array('class' => 'form-preferences')
        );
    }

    /**
     * Gibt ein Formular über ein Template des Plugins aus und legt es für die Prüfung beim Speichern in der Sitzung ab
     */
    private function renderForm(FormPresenter $form, string $template, array $variables = array()): string
    {
        global $gCurrentSession;

        $form->addToSmarty($this->page->getSmartyTemplate());
        $gCurrentSession->addFormObject($form);
        return $this->render($template, $variables);
    }

    /**
     * Gibt ein Template des Plugins mit den übergebenen Variablen aus
     *
     * @param string $template Name der Template-Datei im Ordner templates/
     * @param array<string,mixed> $variables Smarty-Variablen
     * @throws \Smarty\Exception
     */
    private function render(string $template, array $variables = array()): string
    {
        return Helper::plugin()->renderTemplate($this->page, $template, $variables);
    }

    /**
     * Anzeigefelder: welche Profilfelder in der Beitrittserklärung abgefragt werden
     */
    public function createDisplayedFieldsForm(): string
    {
        global $gL10n, $gProfileFields, $gCurrentOrganization;

        $config = $this->pPreferences->config;
        $form = $this->newForm('displayedfields', 'DisplayedFields');

        $form->addMultilineTextInput('main_pretext', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_FORM_PRETEXT'), (string) ($config['main_texts']['main_pretext'] ?? ''), 4, array(
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_FORM_TEXT_DESC'
        ));
        $form->addCheckbox('usr_login_name', $gL10n->get('SYS_USERNAME'), (bool) $config['usr_login_name']['displayed'], array(
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_LOGIN_NAME_DESC'
        ));

        $categories = array();
        foreach ($gProfileFields->getProfileFields() as $field) {
            $usfId = (int) $field->getValue('usf_id');
            $catId = (int) $field->getValue('cat_id');
            if (!isset($categories[$catId])) {
                $categories[$catId] = array(
                    'name' => (string) $field->getValue('cat_name'),
                    'note' => $field->getValue('cat_org_id') === null || (int) $field->getValue('cat_org_id') === 0
                        ? $gL10n->get('SYS_DATA_MULTI_ORGA')
                        : $gL10n->get('SYS_VISIBLE_FOR') . ' ' . $gCurrentOrganization->getValue('org_longname'),
                    'basic' => $field->getValue('cat_name_intern') === 'BASIC_DATA',
                    'fields' => array()
                );
            }
            $form->addCheckbox('usf_' . $usfId, (string) $field->getValue('usf_name'), in_array($usfId, array_map('intval', (array) $config['fields']['profile_fields']), true));
            $categories[$catId]['fields'][] = 'usf_' . $usfId;
        }

        $form->addMultilineTextInput('main_posttext', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_FORM_POSTTEXT'), (string) ($config['main_texts']['main_posttext'] ?? ''), 4, array(
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_FORM_TEXT_DESC'
        ));
        $form->addSubmitButton('adm_button_save_pdm_displayedfields', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        return $this->renderForm($form, 'preferences.displayedfields.plugin.declarationofmembership.tpl', array('pdmCategories' => $categories));
    }

    /**
     * Pflichtfelder und Infotexte der angezeigten Felder
     */
    public function createRequiredFieldsForm(): string
    {
        global $gL10n, $gProfileFields;

        $config = $this->pPreferences->config;
        $form = $this->newForm('requiredfields', 'RequiredFields');
        $displayed = array_map('intval', (array) $config['fields']['profile_fields']);

        $categories = array();
        foreach ($gProfileFields->getProfileFields() as $field) {
            $usfId = (int) $field->getValue('usf_id');
            $catId = (int) $field->getValue('cat_id');
            if (!in_array($usfId, $displayed, true)) {
                continue;
            }

            if (!isset($categories[$catId])) {
                $categories[$catId] = array(
                    'name' => (string) $field->getValue('cat_name'),
                    'pre' => 'cat_' . $catId . '_pretext',
                    'post' => 'cat_' . $catId . '_posttext',
                    'login' => false,
                    'fields' => array()
                );
                $form->addMultilineTextInput('cat_' . $catId . '_pretext', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CATEGORY_PRETEXT'), (string) ($config['cat_texts'][$catId . '_pretext'] ?? ''), 2, array(
                    'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_CATEGORY_TEXT_DESC'
                ));
                $form->addMultilineTextInput('cat_' . $catId . '_posttext', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CATEGORY_POSTTEXT'), (string) ($config['cat_texts'][$catId . '_posttext'] ?? ''), 2, array(
                    'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_CATEGORY_TEXT_DESC'
                ));

                if ($field->getValue('cat_name_intern') === 'BASIC_DATA' && $config['usr_login_name']['displayed']) {
                    $categories[$catId]['login'] = true;
                    $form->addCheckbox('usr_login_name_rqd', $gL10n->get('SYS_USERNAME'), (bool) $config['usr_login_name']['required']);
                    $form->addMultilineTextInput('usr_login_name_fieldtext', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_FIELDTEXT'), (string) ($config['usr_login_name']['fieldtext'] ?? ''), 1);
                }
            }

            // „Erforderliche Eingabe“ in Admidio = immer Pflichtfeld (gesperrt)
            $requiredByAdmidio = in_array((int) $field->getValue('usf_required_input'), array(1, 2), true);
            $form->addCheckbox(
                'rqd_' . $usfId,
                $field->getValue('usf_name') . ($requiredByAdmidio ? ' (' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_REQUIRED_BY_ADMIDIO') . ')' : ''),
                $requiredByAdmidio || in_array($usfId, array_map('intval', (array) $config['fields']['required_fields']), true),
                array('property' => $requiredByAdmidio ? FormPresenter::FIELD_DISABLED : FormPresenter::FIELD_DEFAULT)
            );
            $form->addMultilineTextInput('fieldtext_' . $usfId, $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_FIELDTEXT'), (string) ($config['field_texts'][$usfId . '_fieldtext'] ?? ''), 1);
            $categories[$catId]['fields'][] = $usfId;
        }

        $form->addSubmitButton('adm_button_save_pdm_requiredfields', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        return $this->renderForm($form, 'preferences.requiredfields.plugin.declarationofmembership.tpl', array('pdmCategories' => $categories));
    }

    /**
     * Antragsverfahren des Plugins
     */
    public function createApplicationForm(): string
    {
        global $gL10n;

        $applicationService = new ApplicationService($this->pPreferences);
        $config = $this->pPreferences->config['application'];
        $form = $this->newForm('application', 'Application');

        $form->addCheckbox('application_active', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_ENABLED'), (bool) $config['enabled'], array(
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_ENABLED_DESC'
        ));

        $html = '';
        foreach ($config['enabled'] ? $applicationService->getConfigurationErrors() : array() as $error) {
            $html .= '<div class="alert alert-danger mb-2" role="alert"><i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>' . $error . '</div>';
        }
        if ($html !== '') {
            // die Rollen stehen in der Karte „Rollen und Berechtigungen“
            $html .= '<p class="small mb-2"><a class="link-primary" href="#pdm_card_roles"><i class="bi bi-arrow-down-circle me-1" aria-hidden="true"></i>'
                . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ROLES_PERMISSIONS') . '</a></p>';
        }
        $html .= '<a class="btn btn-outline-primary" href="' . SecurityUtils::encodeHTML(Helper::url('applications.php')) . '">'
            . '<i class="bi bi-person-check me-1" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATIONS') . '</a>';
        $form->addCustomContent('application_status', '', $html);

        $yesNo = array(0 => $gL10n->get('SYS_NO'), 1 => $gL10n->get('SYS_YES'));
        $form->addRadioButton('optin', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_OPTIN'), $yesNo, array(
            'defaultValue' => (int) $config['optin'],
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_OPTIN_DESC'
        ));
        $form->addInput('optin_days', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_OPTIN_DAYS'), (string) (int) $config['optin_days'], array(
            'type' => 'number',
            'minNumber' => 1,
            'maxNumber' => 365,
            'step' => 1,
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_OPTIN_DAYS_DESC'
        ));
        $form->addRadioButton('delete_refused', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETE_REFUSED'), $yesNo, array(
            'defaultValue' => (int) $config['delete_refused'],
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_DELETE_REFUSED_DESC',
            // abgelehnte Antragsteller bleiben sonst mit allen Angaben (ggf. IBAN) gespeichert
            'alertWarning' => (int) $config['delete_refused'] === 1 ? '' : $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETE_REFUSED_WARNING')
        ));
        $form->addRadioButton('send_login', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SEND_LOGIN'), $yesNo, array(
            'defaultValue' => (int) $config['send_login'],
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_SEND_LOGIN_DESC'
        ));

        $form->addRadioButton('resolution', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RESOLUTION'), $yesNo, array(
            'defaultValue' => (int) ($config['resolution'] ?? 0),
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_RESOLUTION_DESC'
        ));

        $html = '<a class="btn btn-outline-primary" href="' . SecurityUtils::encodeHTML(Helper::url('application_texts.php')) . '">'
            . '<i class="bi bi-pencil-square me-1" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_EDIT_APPLICATION_TEXTS') . '</a>';
        $form->addCustomContent('application_texts_link', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_TEXTS'), $html, array(
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_APPLICATION_TEXTS_DESC',
            'alertWarning' => $gL10n->get('ORG_NOT_SAVED_SETTINGS_LOST')
        ));

        $form->addSubmitButton('adm_button_save_pdm_application', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        return $this->renderForm($form, 'preferences.application.plugin.declarationofmembership.tpl');
    }

    /**
     * Organisation, für die Besucher ihre Anträge stellen (gilt für alle Organisationen)
     */
    public function createOrganizationForm(): string
    {
        global $gL10n, $gDb;

        $form = $this->newForm('organization', 'Organization');
        $form->addSelectBoxFromSql('org_id', $gL10n->get('SYS_ORGANIZATION'), $gDb,
            'SELECT org_id, org_longname FROM ' . TBL_ORGANIZATIONS . ' ORDER BY org_longname ASC, org_shortname ASC',
            array(
                'defaultValue' => (int) $this->pPreferences->config['registration_org']['org_id'],
                'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_ORGANIZATION_DESC',
                'showContextDependentFirstEntry' => false
            )
        );
        $form->addSubmitButton('adm_button_save_pdm_organization', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        return $this->renderForm($form, 'preferences.organization.plugin.declarationofmembership.tpl');
    }

    /**
     * Optionen des Formulars der aktuellen Organisation: Kiosk-Modus, automatischer Anmeldename, Schutz vor Bots
     */
    public function createOptionsForm(): string
    {
        global $gL10n;

        $config = $this->pPreferences->config;
        $form = $this->newForm('options', 'Options');

        $yesNo = array(0 => $gL10n->get('SYS_NO'), 1 => $gL10n->get('SYS_YES'));
        $form->addRadioButton('kiosk_mode', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_KIOSK_MODE'), $yesNo, array(
            'defaultValue' => (int) $config['options']['kiosk_mode'],
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_KIOSK_MODE_DESC'
        ));
        $form->addRadioButton('auto_login_name', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_AUTO_LOGIN_NAME'), $yesNo, array(
            'property' => $config['usr_login_name']['displayed'] ? FormPresenter::FIELD_DISABLED : FormPresenter::FIELD_DEFAULT,
            'defaultValue' => (int) $config['options']['auto_login_name'],
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_AUTO_LOGIN_NAME_DESC'
        ));
        $form->addSelectBox('captcha', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_PROTECTION'), array(
            'altcha' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_PROTECTION_ALTCHA'),
            'admidio' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_PROTECTION_ADMIDIO')
        ), array(
            'defaultValue' => ($config['options']['captcha'] ?? 'altcha') === 'admidio' ? 'admidio' : 'altcha',
            'showContextDependentFirstEntry' => false,
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_SPAM_PROTECTION_DESC'
        ));
        $form->addSubmitButton('adm_button_save_pdm_options', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        return $this->renderForm($form, 'preferences.options.plugin.declarationofmembership.tpl');
    }

    /**
     * Papieranträge und Löschfristen (zentral für alle Anträge der Organisation)
     */
    public function createRecordsForm(): string
    {
        global $gL10n;

        $config = $this->pPreferences->config['records'] ?? array();
        $phpLimitMb = max(1, (int) floor(RecordService::phpUploadLimitBytes() / 1024 / 1024));
        $form = $this->newForm('records', 'Records');

        $form->addInput('max_upload_mb', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MAX_UPLOAD_MB'),
            (string) min($phpLimitMb, max(1, (int) ($config['max_upload_mb'] ?? RecordService::DEFAULT_MAX_UPLOAD_MB))), array(
                'type' => 'number',
                'minNumber' => 1,
                'maxNumber' => $phpLimitMb,
                'step' => 1,
                'property' => FormPresenter::FIELD_REQUIRED,
                'helpTextId' => array('PLG_DECLARATION_OF_MEMBERSHIP_MAX_UPLOAD_MB_DESC', array((string) $phpLimitMb))
            ));
        $form->addInput('accepted_years', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RETENTION_ACCEPTED'),
            (string) (int) ($config['accepted_years'] ?? RecordService::DEFAULT_ACCEPTED_YEARS), array(
                'type' => 'number',
                'minNumber' => 0,
                'maxNumber' => 30,
                'step' => 1,
                'property' => FormPresenter::FIELD_REQUIRED,
                'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_RETENTION_ACCEPTED_DESC'
            ));
        $form->addInput('refused_months', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_RETENTION_REFUSED'),
            (string) (int) ($config['refused_months'] ?? RecordService::DEFAULT_REFUSED_MONTHS), array(
                'type' => 'number',
                'minNumber' => 0,
                'maxNumber' => 120,
                'step' => 1,
                'property' => FormPresenter::FIELD_REQUIRED,
                'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_RETENTION_REFUSED_DESC'
            ));
        $form->addInput('log_years', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_YEARS'),
            (string) max(1, (int) ($config['log_years'] ?? DeletionLogService::DEFAULT_LOG_YEARS)), array(
                'type' => 'number',
                'minNumber' => 1,
                'maxNumber' => 30,
                'step' => 1,
                'property' => FormPresenter::FIELD_REQUIRED,
                'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_LOG_YEARS_DESC'
            ));
        if (Helper::isUserAuthorizedForDeletionLog($this->pPreferences)) {
            $html = '<a class="btn btn-outline-primary" href="' . SecurityUtils::encodeHTML(Helper::url('deletion_log.php')) . '">'
                . '<i class="bi bi-journal-x me-1" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_LOG') . '</a>';
            $form->addCustomContent('deletion_log_link', '', $html, array('helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_DELETION_LOG_DESC'));
        }
        $form->addSubmitButton('adm_button_save_pdm_records', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        return $this->renderForm($form, 'preferences.records.plugin.declarationofmembership.tpl');
    }

    /**
     * Automatische Antwortmail an neue Antragsteller
     */
    public function createAutoReplyMailForm(): string
    {
        global $gL10n;

        $form = $this->newForm('autoreplymail', 'AutoreplyMail');
        $form->addCheckbox('autoreplymail_active', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACCESS_TO_MODULE_AUTOREPLYMAIL'),
            (bool) $this->pPreferences->config['emailnotification']['access_to_module'],
            array('helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_ACCESS_TO_MODULE_AUTOREPLYMAIL_DESC')
        );

        $html = '<a class="btn btn-outline-primary" href="' . SecurityUtils::encodeHTML(Helper::url('autoreplymail.php')) . '">'
            . '<i class="bi bi-pencil-square me-1" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SWITCH_TO_AUTOREPLYMAIL_KONFIGURATION') . '</a>';
        $form->addCustomContent('autoreplymail_link', '', $html, array(
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_SWITCH_TO_AUTOREPLYMAIL_KONFIGURATION_DESC',
            'alertWarning' => $gL10n->get('ORG_NOT_SAVED_SETTINGS_LOST')
        ));
        $form->addSubmitButton('adm_button_save_pdm_autoreply', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        return $this->renderForm($form, 'preferences.autoreplymail.plugin.declarationofmembership.tpl');
    }

    /**
     * Rollen und Berechtigungen an einer Stelle: Rollen des Antragsverfahrens, Genehmiger, Datenschutz,
     * Zugriff auf die Einstellungen (nur Administratoren) und Sichtbarkeit des Menüeintrags.
     * Rollen legt das Plugin nicht selbst an; es verlinkt auf Gruppen & Rollen von Admidio.
     */
    public function createRolesForm(): string
    {
        global $gL10n, $gCurrentOrgId, $gDb, $gCurrentUser;

        $config = $this->pPreferences->config;
        $isAdministrator = $gCurrentUser->isAdministrator();
        $form = $this->newForm('roles', 'Roles');

        // alle Rollen der aktuellen Organisation, ohne Veranstaltungsrollen
        $sqlAll = array(
            'query' => 'SELECT rol_id, rol_name, cat_name
                          FROM ' . TBL_ROLES . '
                    INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
                         WHERE rol_valid = true
                           AND cat_type = \'ROL\'
                           AND (cat_org_id = ? OR cat_org_id IS NULL)
                      ORDER BY cat_sequence, rol_name',
            'params' => array((int) $gCurrentOrgId)
        );
        // für Antragsteller und Aufnahme zusätzlich keine Administratorrolle
        $sqlApplication = $sqlAll;
        $sqlApplication['query'] = str_replace('WHERE rol_valid = true', 'WHERE rol_valid = true
                           AND rol_administrator = false', $sqlAll['query']);

        $form->addSelectBoxFromSql('applicant_role', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICANT_ROLE'), $gDb, $sqlApplication, array(
            'defaultValue' => (int) $config['application']['applicant_role'] > 0 ? (int) $config['application']['applicant_role'] : '',
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_APPLICANT_ROLE_DESC'
        ));
        $form->addSelectBoxFromSql('member_role', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MEMBER_ROLE'), $gDb, $sqlApplication, array(
            'defaultValue' => (int) $config['application']['member_role'] > 0 ? (int) $config['application']['member_role'] : '',
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_MEMBER_ROLE_DESC'
        ));

        if ($isAdministrator) {
            $form->addSelectBoxFromSql('access_applications', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACCESS_APPLICATIONS'), $gDb, $sqlAll, array(
                'defaultValue' => array_values(array_filter(array_map('intval', (array) ($config['access']['applications'] ?? array())))),
                'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_ACCESS_APPLICATIONS_DESC',
                'multiselect' => true
            ));
            $form->addSelectBoxFromSql('access_privacy', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACCESS_PRIVACY'), $gDb, $sqlAll, array(
                'defaultValue' => array_values(array_filter(array_map('intval', (array) ($config['access']['privacy'] ?? array())))),
                'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_ACCESS_PRIVACY_DESC',
                'multiselect' => true
            ));
            $form->addSelectBoxFromSql('access_preferences', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ACCESS_PREFERENCES'), $gDb, $sqlAll, array(
                'defaultValue' => array_values(array_filter(array_map('intval', (array) ($config['access']['preferences'] ?? array())))),
                'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_ACCESS_PREFERENCES_DESC',
                'multiselect' => true
            ));
        }

        $form->addRadioButton('menu_visibility', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MENU_VISIBILITY'), array(
            0 => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MENU_VISIBILITY_ADMIDIO'),
            1 => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MENU_VISIBILITY_GUESTS')
        ), array(
            'defaultValue' => (int) ($config['options']['menu_visibility'] ?? 0) === 1 ? 1 : 0,
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_MENU_VISIBILITY_DESC'
        ));
        $form->addSelectBoxFromSql('menu_roles', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MENU_ROLES'), $gDb, $sqlAll, array(
            'defaultValue' => array_values(array_filter(array_map('intval', (array) ($config['options']['menu_roles'] ?? array())))),
            'helpTextId' => 'PLG_DECLARATION_OF_MEMBERSHIP_MENU_ROLES_DESC',
            'multiselect' => true
        ));
        $form->addSubmitButton('adm_button_save_pdm_roles', $gL10n->get('SYS_SAVE'), array('icon' => 'bi-check-lg', 'class' => 'offset-sm-3'));

        // Links zu Gruppen & Rollen von Admidio: nur für Benutzer mit dem Recht, Rollen zu verwalten.
        // Admidio kehrt nach dem Speichern einer neuen Rolle über die Navigation zu dieser Seite zurück.
        $roleLinks = '';
        if ($gCurrentUser->isAdministratorRoles()) {
            $rolesUrl = ADMIDIO_URL . FOLDER_MODULES . '/groups-roles/groups_roles.php';
            $roleLinks = '<div class="d-flex flex-wrap column-gap-4">'
                . '<a class="pdm-role-link link-primary d-inline-flex align-items-center py-2 small" href="' . SecurityUtils::encodeHTML($rolesUrl) . '">'
                . '<i class="bi bi-people me-1" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MANAGE_ROLES') . '</a>'
                . '<a class="pdm-role-link link-primary d-inline-flex align-items-center py-2 small" href="' . SecurityUtils::encodeHTML(SecurityUtils::encodeUrl($rolesUrl, array('mode' => 'edit'))) . '">'
                . '<i class="bi bi-plus-circle me-1" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CREATE_ROLE') . '</a>'
                . '</div>';
        }

        return $this->renderForm($form, 'preferences.roles.plugin.declarationofmembership.tpl', array(
            'pdmIsAdministrator' => $isAdministrator,
            'pdmRoleLinks' => $roleLinks,
            'pdmRoleLinksNote' => $roleLinks !== '' ? $gL10n->get('ORG_NOT_SAVED_SETTINGS_LOST') : '',
            'pdmHeadingApplication' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ROLES_HEADING_APPLICATION'),
            'pdmHeadingAccess' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ROLES_HEADING_ACCESS'),
            'pdmHeadingMenu' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ROLES_HEADING_MENU'),
            'pdmApplicantRoleHint' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICANT_ROLE_SETUP', array(
                $gL10n->get('SYS_GROUPS_ROLES'),
                $gL10n->get('SYS_EDIT_ROLE'),
                $gL10n->get('SYS_DEFAULT_ASSIGNMENT_REGISTRATION'),
                $gL10n->get('SYS_PERMISSIONS'),
                $gL10n->get('SYS_VIEW_ROLE_MEMBERSHIPS'),
                $gL10n->get('SYS_VIEW_PROFILES_OF_ROLE_MEMBERS'),
                $gL10n->get('SYS_NOBODY'),
                $gL10n->get('SYS_LEADERS')
            ))
        ));
    }

    /**
     * Informationen zum Plugin (ohne Formular)
     */
    public function createInformationsForm(): string
    {
        global $gL10n;

        return $this->render('preferences.informations.plugin.declarationofmembership.tpl', array(
            'pdmInfo' => array(
                'name' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NAME') . ' (' . Helper::PLUGIN_ID . ')',
                'version' => Helper::plugin()->version,
                'stand' => ConfigTable::STAND,
                'formUrl' => Helper::url('index.php')
            )
        ));
    }
}

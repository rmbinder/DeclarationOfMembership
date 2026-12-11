<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Speichern der Einstellungen
 *
 * Jedes Formular der Einstellungen wird beim Anzeigen in der Sitzung abgelegt. Beim Speichern wird
 * die Eingabe gegen genau dieses Formular geprüft (CSRF-Token, nur angebotene Felder und Werte,
 * HTML wird entfernt) und erst dann übernommen.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\DeclarationOfMembership\Service;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;
use AdmidioPlugin\DeclarationOfMembership\Helper;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

final class PreferencesService
{
    /** Die Formulare der Einstellungen */
    public const PANELS = array('DisplayedFields', 'RequiredFields', 'Application', 'Organization', 'Options', 'AutoreplyMail', 'Records', 'Roles');

    /**
     * Speichert die Eingaben eines Formulars der Einstellungen.
     *
     * @param string $panel Name des Formulars (siehe PANELS)
     * @param array<string,mixed> $postData $_POST
     * @return string Meldung für die Anzeige
     * @throws Exception
     */
    public function save(string $panel, array $postData): string
    {
        global $gL10n, $gCurrentSession, $gProfileFields, $gDb, $gCurrentOrgId;

        if (!in_array($panel, self::PANELS, true)) {
            throw new Exception('SYS_INVALID_PAGE_VIEW');
        }

        // Formular aus der Sitzung holen (prüft das CSRF-Token) und die Eingaben dagegen prüfen
        $form = $gCurrentSession->getFormObject((string) ($postData['adm_csrf_token'] ?? ''));
        $formData = $form->validate($postData);

        $pPreferences = Helper::config();

        switch ($panel) {
            case 'Organization':
                // gilt für alle Organisationen: wird in die Einstellungen jeder Organisation geschrieben
                $orgId = (int) ($formData['org_id'] ?? 0);
                $orgExists = (int) $gDb->queryPrepared('SELECT COUNT(*) FROM ' . TBL_ORGANIZATIONS . ' WHERE org_id = ?', array($orgId))->fetchColumn() > 0;
                if (!$orgExists) {
                    throw new Exception('SYS_INVALID_PAGE_VIEW');
                }
                $pPreferences->config['registration_org']['org_id'] = $orgId;
                $pPreferences->save();
                $pPreferences->updateOrgId();
                return $gL10n->get('SYS_SAVE_DATA');

            case 'Options':
                $pPreferences->config['options']['kiosk_mode'] = (int) ($formData['kiosk_mode'] ?? 0) === 1 ? 1 : 0;
                if (isset($formData['auto_login_name'])) {
                    $pPreferences->config['options']['auto_login_name'] = (int) $formData['auto_login_name'] === 1 ? 1 : 0;
                }
                if (isset($formData['captcha'])) {
                    $pPreferences->config['options']['captcha'] = $formData['captcha'] === SpamProtection::MODE_ALTCHA ? SpamProtection::MODE_ALTCHA : SpamProtection::MODE_ADMIDIO;
                }
                break;

            case 'Records':
                $phpLimitMb = max(1, (int) floor(RecordService::phpUploadLimitBytes() / 1024 / 1024));
                $pPreferences->config['records']['max_upload_mb'] = (string) min($phpLimitMb, max(1, (int) ($formData['max_upload_mb'] ?? RecordService::DEFAULT_MAX_UPLOAD_MB)));
                $pPreferences->config['records']['accepted_years'] = (string) min(30, max(0, (int) ($formData['accepted_years'] ?? RecordService::DEFAULT_ACCEPTED_YEARS)));
                $pPreferences->config['records']['refused_months'] = (string) min(120, max(0, (int) ($formData['refused_months'] ?? RecordService::DEFAULT_REFUSED_MONTHS)));
                $pPreferences->config['records']['log_years'] = (string) min(30, max(1, (int) ($formData['log_years'] ?? DeletionLogService::DEFAULT_LOG_YEARS)));
                break;

            case 'AutoreplyMail':
                $pPreferences->config['emailnotification']['access_to_module'] = (int) ($formData['autoreplymail_active'] ?? 0) === 1 ? 1 : 0;
                break;

            case 'Roles':
                // Rollen des Antragsverfahrens
                $config = &$pPreferences->config['application'];
                if (isset($formData['applicant_role'])) {
                    $config['applicant_role'] = (int) $formData['applicant_role'];
                }
                if (isset($formData['member_role'])) {
                    $config['member_role'] = (int) $formData['member_role'];
                }
                unset($config);
                self::checkApplicationRoles($pPreferences);

                // Genehmiger, Datenschutz und Zugriff auf die Einstellungen: nur Administratoren
                // (die Felder werden anderen Benutzern gar nicht angeboten)
                if ($GLOBALS['gCurrentUser']->isAdministrator()) {
                    $pPreferences->config['access']['applications'] = self::roleIds($formData['access_applications'] ?? array());
                    $pPreferences->config['access']['privacy'] = self::roleIds($formData['access_privacy'] ?? array());
                    $pPreferences->config['access']['preferences'] = self::roleIds($formData['access_preferences'] ?? array());
                }

                // Sichtbarkeit des Menüeintrags
                $pPreferences->config['options']['menu_visibility'] = (int) ($formData['menu_visibility'] ?? 0) === 1 ? 1 : 0;
                $pPreferences->config['options']['menu_roles'] = self::roleIds($formData['menu_roles'] ?? array());
                break;

            case 'Application':
                $config = &$pPreferences->config['application'];
                $config['enabled'] = (int) ($formData['application_active'] ?? 0) === 1 ? 1 : 0;
                if (isset($formData['optin'])) {
                    $config['optin'] = (int) $formData['optin'] === 1 ? 1 : 0;
                }
                if (isset($formData['optin_days'])) {
                    $config['optin_days'] = min(365, max(1, (int) $formData['optin_days']));
                }
                if (isset($formData['delete_refused'])) {
                    $config['delete_refused'] = (int) $formData['delete_refused'] === 1 ? 1 : 0;
                }
                if (isset($formData['send_login'])) {
                    $config['send_login'] = (int) $formData['send_login'] === 1 ? 1 : 0;
                }
                if (isset($formData['resolution'])) {
                    $config['resolution'] = (int) $formData['resolution'] === 1 ? 1 : 0;
                }
                unset($config);
                self::checkApplicationRoles($pPreferences);
                break;

            case 'DisplayedFields':
                $pPreferences->config['main_texts'] = array();
                $pPreferences->config['fields']['profile_fields'] = array();

                foreach ($gProfileFields->getProfileFields() as $field) {
                    if ((int) ($formData['usf_' . $field->getValue('usf_id')] ?? 0) === 1) {
                        $pPreferences->config['fields']['profile_fields'][] = (int) $field->getValue('usf_id');
                    }
                }
                if (count($pPreferences->config['fields']['profile_fields']) === 0) {
                    $pPreferences->config['fields']['profile_fields'] = array('');
                }
                if (trim((string) ($formData['main_pretext'] ?? '')) !== '') {
                    $pPreferences->config['main_texts']['main_pretext'] = (string) $formData['main_pretext'];
                }
                if (trim((string) ($formData['main_posttext'] ?? '')) !== '') {
                    $pPreferences->config['main_texts']['main_posttext'] = (string) $formData['main_posttext'];
                }
                $pPreferences->config['usr_login_name']['displayed'] = (int) ($formData['usr_login_name'] ?? 0) === 1 ? 1 : 0;
                break;

            case 'RequiredFields':
                $pPreferences->config['cat_texts'] = array();
                $pPreferences->config['field_texts'] = array();
                $pPreferences->config['fields']['required_fields'] = array();

                foreach ($gProfileFields->getProfileFields() as $field) {
                    $usfId = (int) $field->getValue('usf_id');
                    $catId = (int) $field->getValue('cat_id');
                    if ((int) ($formData['rqd_' . $usfId] ?? 0) === 1) {
                        $pPreferences->config['fields']['required_fields'][] = $usfId;
                    }
                    foreach (array('pretext', 'posttext') as $kind) {
                        $key = 'cat_' . $catId . '_' . $kind;
                        if (trim((string) ($formData[$key] ?? '')) !== '') {
                            $pPreferences->config['cat_texts'][$catId . '_' . $kind] = (string) $formData[$key];
                        }
                    }
                    if (trim((string) ($formData['fieldtext_' . $usfId] ?? '')) !== '') {
                        $pPreferences->config['field_texts'][$usfId . '_fieldtext'] = (string) $formData['fieldtext_' . $usfId];
                    }
                }
                if (count($pPreferences->config['fields']['required_fields']) === 0) {
                    $pPreferences->config['fields']['required_fields'] = array('');
                }
                if (isset($formData['usr_login_name_rqd'])) {
                    $pPreferences->config['usr_login_name']['required'] = (int) $formData['usr_login_name_rqd'] === 1 ? 1 : 0;
                }
                if (isset($formData['usr_login_name_fieldtext'])) {
                    $pPreferences->config['usr_login_name']['fieldtext'] = (string) $formData['usr_login_name_fieldtext'];
                }
                break;
        }

        $pPreferences->save();
        return $gL10n->get('SYS_SAVE_DATA');
    }

    /**
     * Prüft die Rollen des Antragsverfahrens: eigene Rolle für Antragsteller (siehe getApplicantRoleErrors())
     * und bei eingeschaltetem Verfahren zwei verschiedene, gewählte Rollen
     *
     * @throws Exception
     */
    private static function checkApplicationRoles(ConfigTable $pPreferences): void
    {
        $roleErrors = (new ApplicationService($pPreferences))->getApplicantRoleErrors();
        if (count($roleErrors) > 0) {
            throw new Exception($roleErrors[0]);
        }
        $config = $pPreferences->config['application'];
        if ($config['enabled']) {
            $roleIds = array((int) $config['applicant_role'], (int) $config['member_role']);
            if (in_array(0, $roleIds, true)) {
                throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_SELECT_ROLES');
            }
            if ($roleIds[0] === $roleIds[1]) {
                throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_ROLES_IDENTICAL');
            }
        }
    }

    /**
     * Nur gültige Rollen-IDs der aktuellen Organisation übernehmen
     *
     * @param mixed $values
     * @return array<int,int>
     */
    private static function roleIds(mixed $values): array
    {
        global $gDb, $gCurrentOrgId;

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $values), static fn(int $id): bool => $id > 0)));
        if (count($ids) === 0) {
            return array();
        }

        $sql = 'SELECT rol_id FROM ' . TBL_ROLES . '
            INNER JOIN ' . TBL_CATEGORIES . ' ON cat_id = rol_cat_id
                 WHERE rol_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
                   AND (cat_org_id = ? OR cat_org_id IS NULL)';
        return array_map('intval', $gDb->queryPrepared($sql, array_merge($ids, array((int) $gCurrentOrgId)))->fetchAll(\PDO::FETCH_COLUMN));
    }
}

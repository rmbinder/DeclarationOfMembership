<?php
/**
 ***********************************************************************************************
 * Antragsverfahren des Plugins Beitrittserklärung
 *
 * Ablauf (wenn das Antragsverfahren in den Einstellungen aktiviert ist):
 *
 * 1. Die Beitrittserklärung legt den Antragsteller als Benutzer ohne Anmeldename an.
 *    - mit Opt-in: der Benutzer ist zunächst ungültig (usr_valid = 0) und erhält eine E-Mail mit einem
 *      Bestätigungslink; erst mit dem Klick auf den Link wird er gültig und der Antragsteller-Rolle zugeordnet
 *    - ohne Opt-in: der Benutzer wird sofort gültig und der Antragsteller-Rolle zugeordnet
 * 2. Die berechtigten Rollen werden über den neuen Antrag benachrichtigt.
 * 3. In der Antragsliste wird der Antragsteller aufgenommen (Wechsel in die Mitgliedsrolle, Aufnahme-Mail)
 *    oder abgelehnt (Absage-Mail, Antragsteller löschen oder aus der Rolle entfernen).
 *
 * Unbestätigte Anträge werden in der Tabelle adm_plugin_pdm_applications geführt und nach Ablauf der
 * Gültigkeit des Links gelöscht.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */
namespace AdmidioPlugin\DeclarationOfMembership\Service;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

use Admidio\Infrastructure\Email;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\Infrastructure\Utils\StringUtils;
use Admidio\Roles\Entity\Role;
use Admidio\Users\Entity\User;
use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;
use AdmidioPlugin\DeclarationOfMembership\Helper;

class ApplicationService
{
    /**
     * @var ConfigTable Die Konfiguration des Plugins
     */
    private ConfigTable $pPreferences;

    /**
     * @var array Meldungen über E-Mails, die nicht gesendet werden konnten
     */
    private array $mailErrors = array();

    /**
     * @param ConfigTable $pPreferences Die eingelesene Konfiguration des Plugins
     */
    public function __construct(ConfigTable $pPreferences)
    {
        $this->pPreferences = $pPreferences;
    }

    /**
     * Name der Tabelle mit den unbestätigten Anträgen
     *
     * @return string
     */
    public static function getTableName(): string
    {
        return TABLE_PREFIX . '_plugin_pdm_applications';
    }

    /**
     * Legt die Tabelle für die unbestätigten Anträge an, falls es sie noch nicht gibt.
     * Nur für die Update-Schritte; bei einer neuen Installation legt db_scripts/install.sql sie an.
     *
     * @return void
     * @throws Exception
     */
    public static function createTable(): void
    {
        global $gDb;

        if (ConfigTable::tableExists(self::getTableName())) {
            return;
        }

        $sql = 'CREATE TABLE ' . self::getTableName() . ' (
                pda_id          integer         unsigned    NOT NULL    AUTO_INCREMENT,
                pda_org_id      integer         unsigned    NOT NULL,
                pda_usr_id      integer         unsigned    NOT NULL,
                pda_token       varchar(100)                NOT NULL,
                pda_timestamp   timestamp                   NOT NULL    DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (pda_id) )
                ENGINE = InnoDB
                DEFAULT CHARSET = utf8mb4
                COLLATE = utf8mb4_unicode_ci';
        $gDb->queryPrepared($sql);
    }

    /**
     * Löscht die Tabelle für die unbestätigten Anträge (Deinstallation)
     *
     * @return void
     * @throws Exception
     */
    public static function dropTable(): void
    {
        global $gDb;

        if (ConfigTable::tableExists(self::getTableName())) {
            // die noch nicht bestätigten Antragsteller sind ungültige Benutzer ohne Bedeutung und werden mitgelöscht
            $sql = 'SELECT pda_usr_id FROM ' . self::getTableName();
            $statement = $gDb->queryPrepared($sql);
            while ($usrId = $statement->fetchColumn()) {
                self::deleteUnconfirmedUser((int) $usrId, false);
            }

            $gDb->queryPrepared('DROP TABLE ' . self::getTableName());
        }
    }

    /**
     * Ist das Antragsverfahren des Plugins aktiviert?
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return !empty($this->pPreferences->config['application']['enabled']);
    }

    /**
     * Wird bei der Aufnahme das Datum des Vorstandsbeschlusses abgefragt?
     */
    public function isResolutionEnabled(): bool
    {
        return !empty($this->pPreferences->config['application']['resolution']);
    }

    /**
     * Ist das Opt-in aktiviert?
     *
     * @return bool
     */
    public function isOptinEnabled(): bool
    {
        return !empty($this->pPreferences->config['application']['optin']);
    }

    /**
     * Prüft die Konfiguration des Antragsverfahrens. Liefert eine Liste mit Fehlermeldungen; eine leere Liste
     * bedeutet, dass das Antragsverfahren benutzt werden kann.
     *
     * @return array
     * @throws Exception
     */
    public function getConfigurationErrors(): array
    {
        global $gL10n, $gDb, $gCurrentOrgId, $gProfileFields;

        $errors = array();

        foreach (array('applicant_role' => 'PLG_DECLARATION_OF_MEMBERSHIP_APPLICANT_ROLE', 'member_role' => 'PLG_DECLARATION_OF_MEMBERSHIP_MEMBER_ROLE') as $key => $label) {
            $roleId = (int) ($this->pPreferences->config['application'][$key] ?? 0);
            $role = new Role($gDb, $roleId);
            if ($roleId === 0 || (int) $role->getValue('rol_id') === 0 || !$role->getValue('rol_valid')) {
                $errors[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_ROLE_MISSING', array($gL10n->get($label)));
            } elseif ($role->getValue('cat_org_id') !== null && (int) $role->getValue('cat_org_id') !== (int) $gCurrentOrgId) {
                $errors[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_ROLE_MISSING', array($gL10n->get($label)));
            } elseif ($role->getValue('rol_administrator')) {
                $errors[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_ROLE_ADMINISTRATOR', array($gL10n->get($label)));
            }
        }

        if ((int) ($this->pPreferences->config['application']['applicant_role'] ?? 0) > 0
            && $this->pPreferences->config['application']['applicant_role'] == $this->pPreferences->config['application']['member_role']) {
            $errors[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_ROLES_IDENTICAL');
        }

        $errors = array_merge($errors, $this->getApplicantRoleErrors());

        if ($this->isOptinEnabled()) {
            $emailId = (int) $gProfileFields->getProperty('EMAIL', 'usf_id');
            // Pflichtfeld über die Plugin-Einstellung oder über "Erforderliche Eingabe" des Admidio-Profilfelds
            $emailRequired = in_array($emailId, $this->pPreferences->config['fields']['required_fields'])
                || in_array((int) $gProfileFields->getProperty('EMAIL', 'usf_required_input'), array(1, 2), true);
            if (!in_array($emailId, $this->pPreferences->config['fields']['profile_fields']) || !$emailRequired) {
                $errors[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_OPTIN_EMAIL', array($gProfileFields->getProperty('EMAIL', 'usf_name')));
            }
        }

        return $errors;
    }

    /**
     * Prüft, ob die Antragsteller-Rolle eine eigene Rolle nur für Antragsteller ist. Die Antragsliste zeigt alle
     * Mitglieder dieser Rolle als offene Anträge; ist es eine Mitgliederrolle (z. B. die Standardrolle für
     * Registrierungen), erscheinen alle Mitglieder als Antragsteller und ein „Ablehnen“ könnte sie löschen.
     * Fehler: die Rolle ist die Standardrolle für Registrierungen, oder sie enthält Kontakte, die Anmeldedaten haben
     * (Antragsteller haben nie welche) oder auch Mitglied der Mitgliederrolle sind.
     *
     * @return array<int,string>
     * @throws Exception
     */
    public function getApplicantRoleErrors(): array
    {
        global $gL10n, $gDb;

        $roleId = (int) ($this->pPreferences->config['application']['applicant_role'] ?? 0);
        $memberRoleId = (int) ($this->pPreferences->config['application']['member_role'] ?? 0);
        if ($roleId <= 0) {
            return array();
        }
        $role = new Role($gDb, $roleId);
        if ((int) $role->getValue('rol_id') === 0) {
            return array();
        }
        $roleName = (string) $role->getValue('rol_name');

        if ($role->getValue('rol_default_registration')) {
            return array($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_APPLICANT_ROLE_DEFAULT', array(
                $roleName,
                $gL10n->get('SYS_GROUPS_ROLES'),
                $gL10n->get('SYS_EDIT_ROLE'),
                $gL10n->get('SYS_DEFAULT_ASSIGNMENT_REGISTRATION')
            )));
        }

        $sql = 'SELECT COUNT(DISTINCT mem.mem_usr_id)
                  FROM ' . TBL_MEMBERS . ' AS mem
            INNER JOIN ' . TBL_USERS . ' AS usr ON usr.usr_id = mem.mem_usr_id
                 WHERE mem.mem_rol_id = ?
                   AND mem.mem_begin <= ?
                   AND mem.mem_end >= ?
                   AND usr.usr_valid = true
                   AND ((usr.usr_login_name IS NOT NULL AND usr.usr_login_name <> \'\')
                        OR EXISTS (SELECT 1 FROM ' . TBL_MEMBERS . ' AS mm
                                    WHERE mm.mem_usr_id = mem.mem_usr_id
                                      AND mm.mem_rol_id = ?
                                      AND mm.mem_begin <= ?
                                      AND mm.mem_end >= ?))';
        $count = (int) $gDb->queryPrepared($sql, array($roleId, DATE_NOW, DATE_NOW, $memberRoleId, DATE_NOW, DATE_NOW))->fetchColumn();
        if ($count > 0) {
            return array($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_APPLICANT_ROLE_MEMBERS', array($roleName, (string) $count)));
        }
        return array();
    }

    /**
     * Speichert einen neuen Antrag. Der übergebene Benutzer ist mit den Profildaten befüllt, aber noch nicht gespeichert.
     *
     * @param User $user Der neue Antragsteller
     * @return bool **true**, wenn eine Opt-in-Mail gesendet wurde und der Antrag noch bestätigt werden muss
     * @throws Exception
     */
    public function createApplication(User $user): bool
    {
        global $gDb, $gCurrentOrgId, $gL10n;

        $errors = $this->getConfigurationErrors();
        if (count($errors) > 0) {
            throw new Exception($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_NOT_CONFIGURED'));
        }

        // Antragsteller erhalten keinen Anmeldenamen und damit keinen Login
        $user->setValue('usr_login_name', '');

        $user->saveChangesWithoutRights();

        if ($this->isOptinEnabled()) {
            if ($user->getValue('EMAIL') === '') {
                throw new Exception($gL10n->get('SYS_FIELD_EMPTY', array($GLOBALS['gProfileFields']->getProperty('EMAIL', 'usf_name'))));
            }

            $gDb->startTransaction();

            $user->setValue('usr_valid', 0);
            $user->save();

            $token = SecurityUtils::getRandomString(50);
            $sql = 'INSERT INTO ' . self::getTableName() . ' (pda_org_id, pda_usr_id, pda_token, pda_timestamp)
                    VALUES (?, ?, ?, ?)';
            $gDb->queryPrepared($sql, array((int) $gCurrentOrgId, (int) $user->getValue('usr_id'), $token, DATETIME_NOW));

            $gDb->endTransaction();

            $confirmationLink = Helper::url('confirm.php', array('user_uuid' => (string) $user->getValue('usr_uuid'), 'token' => $token));

            // ohne die Opt-in-Mail kann der Antrag nicht bestätigt werden, deshalb hier einen Fehler melden
            if (!$this->sendMailToUser('optin', $user, array(
                '#confirmation_link#' => $confirmationLink,
                '#confirmation_days#' => (string) (int) $this->pPreferences->config['application']['optin_days']
            ))) {
                // ohne Mail kein Bestätigungslink: Antrag wieder entfernen, damit ein neuer Versuch möglich ist
                self::deleteUnconfirmedUser((int) $user->getValue('usr_id'), false);
                throw new Exception($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_OPTIN_MAIL'));
            }

            RecordService::create($user);

            return true;
        }

        $gDb->startTransaction();
        $user->setValue('usr_valid', 1);
        $user->save();
        $this->activateApplicant($user);
        RecordService::create($user);
        $gDb->endTransaction();

        $this->notifyAuthorizedRoles($user);

        return false;
    }

    /**
     * Erfasst einen unterschriebenen Papierantrag (nur berechtigte Genehmiger). Der Antrag gilt sofort als
     * bestätigt: keine Bestätigungsmail, keine automatische Antwortmail, keine Benachrichtigung der Genehmiger.
     *
     * @param User $user Der neue Antragsteller
     * @param string $signedDate Datum der Unterschrift (Y-m-d)
     * @param array{name:string,type:string,size:int}|null $file abgelegtes Dokument (siehe RecordService::storeUpload())
     * @throws Exception
     */
    public function createPaperApplication(User $user, string $signedDate, ?array $file): void
    {
        global $gDb, $gL10n;

        if (!self::isUserAuthorizedForApplications($this->pPreferences)) {
            throw new Exception('SYS_NO_RIGHTS');
        }
        if (count($this->getConfigurationErrors()) > 0) {
            throw new Exception($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_ERROR_NOT_CONFIGURED'));
        }

        $user->setValue('usr_login_name', '');
        $user->saveChangesWithoutRights();

        $gDb->startTransaction();
        $user->setValue('usr_valid', 1);
        $user->save();
        $this->activateApplicant($user);
        RecordService::create($user, array('signed_date' => $signedDate, 'file' => $file));
        $gDb->endTransaction();
    }

    /**
     * Status eines Bestätigungslinks, ohne den Antrag zu verändern. Der Link aus der Opt-in-Mail zeigt nur eine Seite
     * mit einem Button an; erst der Klick auf den Button bestätigt den Antrag. So können Mailscanner, die Links vorab
     * aufrufen, einen Antrag nicht versehentlich bestätigen.
     *
     * @param string $userUuid UUID des Antragstellers
     * @param string $token    Token aus dem Bestätigungslink
     * @return array array('state' => 'pending'|'confirmed'|'invalid', 'user' => User|null)
     * @throws Exception
     */
    public function getConfirmationState(string $userUuid, string $token): array
    {
        global $gDb, $gProfileFields, $gCurrentOrgId;

        // abgelaufene Anträge vorher entfernen, damit ein abgelaufener Link nicht mehr funktioniert
        DeletionLogService::setTrigger(DeletionLogService::TRIGGER_DAILY);
        try {
            $this->deleteExpiredApplications();
        } finally {
            DeletionLogService::setTrigger(DeletionLogService::TRIGGER_MANUAL);
        }

        $user = new User($gDb, $gProfileFields);
        if ($userUuid === '' || !$user->readDataByUuid($userUuid)) {
            return array('state' => 'invalid', 'user' => null);
        }

        $sql = 'SELECT pda_token
                  FROM ' . self::getTableName() . '
                 WHERE pda_usr_id = ?
                   AND pda_org_id = ?';
        $storedToken = $gDb->queryPrepared($sql, array((int) $user->getValue('usr_id'), (int) $gCurrentOrgId))->fetchColumn();

        if ($storedToken !== false) {
            if ($token !== '' && hash_equals((string) $storedToken, $token)) {
                return array('state' => 'pending', 'user' => $user);
            }
            return array('state' => 'invalid', 'user' => null);
        }

        // kein offener Antrag mehr: wurde der Antrag bereits bestätigt, ist der Benutzer gültig
        if ($user->getValue('usr_valid')) {
            return array('state' => 'confirmed', 'user' => null);
        }

        return array('state' => 'invalid', 'user' => null);
    }

    /**
     * Bestätigt einen Antrag über den Link aus der Opt-in-Mail
     *
     * @param string $userUuid UUID des Antragstellers
     * @param string $token    Token aus dem Bestätigungslink
     * @return User Der bestätigte Antragsteller
     * @throws Exception
     */
    public function confirmApplication(string $userUuid, string $token): User
    {
        global $gDb, $gProfileFields, $gCurrentOrgId;

        // abgelaufene Anträge vorher entfernen, damit ein abgelaufener Link nicht mehr funktioniert
        DeletionLogService::setTrigger(DeletionLogService::TRIGGER_DAILY);
        try {
            $this->deleteExpiredApplications();
        } finally {
            DeletionLogService::setTrigger(DeletionLogService::TRIGGER_MANUAL);
        }

        $user = new User($gDb, $gProfileFields);
        if ($userUuid === '' || $token === '' || !$user->readDataByUuid($userUuid)) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_CONFIRMATION_INVALID');
        }

        $sql = 'SELECT pda_id, pda_token
                  FROM ' . self::getTableName() . '
                 WHERE pda_usr_id = ?
                   AND pda_org_id = ?';
        $row = $gDb->queryPrepared($sql, array((int) $user->getValue('usr_id'), (int) $gCurrentOrgId))->fetch();

        if ($row === false || !hash_equals((string) $row['pda_token'], $token)) {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_CONFIRMATION_INVALID');
        }

        $gDb->startTransaction();

        $user->saveChangesWithoutRights();
        $user->setValue('usr_valid', 1);
        $user->save();

        $this->activateApplicant($user);

        $gDb->queryPrepared('DELETE FROM ' . self::getTableName() . ' WHERE pda_id = ?', array((int) $row['pda_id']));

        $gDb->endTransaction();

        $this->notifyAuthorizedRoles($user);

        return $user;
    }

    /**
     * Ordnet den Antragsteller der Antragsteller-Rolle zu
     *
     * @param User $user
     * @return void
     * @throws Exception
     */
    private function activateApplicant(User $user): void
    {
        global $gDb;

        $role = new Role($gDb, (int) $this->pPreferences->config['application']['applicant_role']);
        $role->startMembership((int) $user->getValue('usr_id'));
    }

    /**
     * Nimmt einen Antragsteller auf: Antragsteller-Rolle beenden, Mitgliedsrolle zuweisen, Aufnahme-Mail senden
     * und optional Zugangsdaten erzeugen.
     *
     * @param User $user
     * @return void
     * @throws Exception
     */
    public function acceptApplicant(User $user, ?string $resolutionDate = null): void
    {
        global $gDb, $gCurrentUser, $gSettingsManager;

        $usrId = (int) $user->getValue('usr_id');

        $gDb->startTransaction();

        $memberRole = new Role($gDb, (int) $this->pPreferences->config['application']['member_role']);
        $memberRole->startMembership($usrId);

        $this->removeFromApplicantRole($usrId);

        RecordService::decide($usrId, RecordService::STATUS_ACCEPTED, (string) $user->getValue('FIRST_NAME'), (string) $user->getValue('LAST_NAME'), $resolutionDate);

        $gDb->endTransaction();

        $this->sendMailToUser('accept', $user);

        // optional: Zugangsdaten erzeugen und senden (geht nur mit E-Mail-Adresse und den Rechten von Admidio dafür)
        if (!empty($this->pPreferences->config['application']['send_login'])) {
            if ($user->getValue('EMAIL') === ''
                || !$gSettingsManager->getBool('system_notifications_enabled')
                || !($gCurrentUser->isAdministrator() || $gCurrentUser->isAdministratorRegistration())) {
                $this->mailErrors[] = $GLOBALS['gL10n']->get('PLG_DECLARATION_OF_MEMBERSHIP_LOGIN_NOT_SENT');
                return;
            }

            if ((string) $user->getValue('usr_login_name') === '') {
                $user->setValue('usr_login_name', $this->createUniqueLoginName($user));
                $user->save();
            }

            try {
                $user->sendNewPassword();
            } catch (\Throwable $e) {
                $GLOBALS['gLogger']->warning('DeclarationOfMembership: login data could not be sent: ' . $e->getMessage());
                $this->mailErrors[] = $GLOBALS['gL10n']->get('PLG_DECLARATION_OF_MEMBERSHIP_LOGIN_NOT_SENT');
            }
        }
    }

    /**
     * Lehnt einen Antrag ab: Absage-Mail senden, danach den Antragsteller löschen oder nur aus der Antragsteller-Rolle entfernen.
     *
     * @param User $user
     * @param bool $sendMail Absage-Mail senden?
     * @return void
     * @throws Exception
     */
    public function refuseApplicant(User $user, bool $sendMail = true): void
    {
        if ($sendMail) {
            $this->sendMailToUser('refuse', $user);
        }

        // Verlauf: Eintrag und Dokument bleiben bis zum Ablauf der Löschfrist für abgelehnte Anträge
        RecordService::decide((int) $user->getValue('usr_id'), RecordService::STATUS_REFUSED, (string) $user->getValue('FIRST_NAME'), (string) $user->getValue('LAST_NAME'));

        if (!empty($this->pPreferences->config['application']['delete_refused'])) {
            // Löschprotokoll: der Kontakt wird gelöscht; Eintrag und Dokument im Verlauf bleiben bis zur Löschfrist
            $record = RecordService::getLatestByUser((int) $user->getValue('usr_id'), RecordService::STATUS_REFUSED);
            if ($record !== null) {
                DeletionLogService::logRecord($record, DeletionLogService::REASON_REFUSED);
            } else {
                DeletionLogService::log((int) $GLOBALS['gCurrentOrgId'], null, RecordService::STATUS_REFUSED, null, DATETIME_NOW, DeletionLogService::REASON_REFUSED);
            }
            $user->delete();
        } else {
            $this->removeFromApplicantRole((int) $user->getValue('usr_id'));
        }
    }

    /**
     * Beendet die Mitgliedschaft in der Antragsteller-Rolle. Eine Mitgliedschaft, die erst heute begonnen hat, wird
     * gelöscht, weil Admidio eine Mitgliedschaft immer zum Vortag beendet.
     *
     * @param int $usrId
     * @return void
     * @throws Exception
     */
    private function removeFromApplicantRole(int $usrId): void
    {
        global $gDb;

        $applicantRoleId = (int) $this->pPreferences->config['application']['applicant_role'];

        $sql = 'DELETE FROM ' . TBL_MEMBERS . '
                 WHERE mem_rol_id = ?
                   AND mem_usr_id = ?
                   AND mem_begin >= ?';
        $gDb->queryPrepared($sql, array($applicantRoleId, $usrId, DATE_NOW));

        $role = new Role($gDb, $applicantRoleId);
        $role->stopMembership($usrId);
    }

    /**
     * Prüft, ob der Benutzer aktuell Mitglied der Antragsteller-Rolle ist
     *
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function isApplicant(User $user): bool
    {
        global $gDb;

        $sql = 'SELECT COUNT(*)
                  FROM ' . TBL_MEMBERS . '
                 WHERE mem_rol_id = ?
                   AND mem_usr_id = ?
                   AND mem_begin <= ?
                   AND mem_end >= ?';
        $count = $gDb->queryPrepared($sql, array(
            (int) $this->pPreferences->config['application']['applicant_role'],
            (int) $user->getValue('usr_id'),
            DATE_NOW,
            DATE_NOW
        ))->fetchColumn();

        return (int) $count > 0;
    }

    /**
     * Liefert alle aktuellen Antragsteller (Mitglieder der Antragsteller-Rolle)
     *
     * @return array
     * @throws Exception
     */
    public function getApplicants(): array
    {
        global $gDb, $gProfileFields;

        $sql = 'SELECT usr_id, usr_uuid, mem_begin,
                       last_name.usd_value AS last_name, first_name.usd_value AS first_name, email.usd_value AS email
                  FROM ' . TBL_MEMBERS . '
            INNER JOIN ' . TBL_USERS . '
                    ON usr_id = mem_usr_id
             LEFT JOIN ' . TBL_USER_DATA . ' AS last_name
                    ON last_name.usd_usr_id = usr_id
                   AND last_name.usd_usf_id = ?
             LEFT JOIN ' . TBL_USER_DATA . ' AS first_name
                    ON first_name.usd_usr_id = usr_id
                   AND first_name.usd_usf_id = ?
             LEFT JOIN ' . TBL_USER_DATA . ' AS email
                    ON email.usd_usr_id = usr_id
                   AND email.usd_usf_id = ?
                 WHERE mem_rol_id = ?
                   AND mem_begin <= ?
                   AND mem_end >= ?
                   AND usr_valid = true
              ORDER BY mem_begin, last_name, first_name';

        return $gDb->queryPrepared($sql, array(
            (int) $gProfileFields->getProperty('LAST_NAME', 'usf_id'),
            (int) $gProfileFields->getProperty('FIRST_NAME', 'usf_id'),
            (int) $gProfileFields->getProperty('EMAIL', 'usf_id'),
            (int) $this->pPreferences->config['application']['applicant_role'],
            DATE_NOW,
            DATE_NOW
        ))->fetchAll();
    }

    /**
     * Liefert alle noch nicht bestätigten Anträge der aktuellen Organisation
     *
     * @return array
     * @throws Exception
     */
    public function getUnconfirmedApplications(): array
    {
        global $gDb, $gProfileFields, $gCurrentOrgId;

        if (!ConfigTable::tableExists(self::getTableName())) {
            return array();
        }

        $sql = 'SELECT usr_id, usr_uuid, pda_timestamp,
                       last_name.usd_value AS last_name, first_name.usd_value AS first_name, email.usd_value AS email
                  FROM ' . self::getTableName() . '
            INNER JOIN ' . TBL_USERS . '
                    ON usr_id = pda_usr_id
             LEFT JOIN ' . TBL_USER_DATA . ' AS last_name
                    ON last_name.usd_usr_id = usr_id
                   AND last_name.usd_usf_id = ?
             LEFT JOIN ' . TBL_USER_DATA . ' AS first_name
                    ON first_name.usd_usr_id = usr_id
                   AND first_name.usd_usf_id = ?
             LEFT JOIN ' . TBL_USER_DATA . ' AS email
                    ON email.usd_usr_id = usr_id
                   AND email.usd_usf_id = ?
                 WHERE pda_org_id = ?
              ORDER BY pda_timestamp';

        return $gDb->queryPrepared($sql, array(
            (int) $gProfileFields->getProperty('LAST_NAME', 'usf_id'),
            (int) $gProfileFields->getProperty('FIRST_NAME', 'usf_id'),
            (int) $gProfileFields->getProperty('EMAIL', 'usf_id'),
            (int) $gCurrentOrgId
        ))->fetchAll();
    }

    /**
     * Löscht einen unbestätigten Antrag (auch den zugehörigen, noch ungültigen Benutzer)
     *
     * @param string $userUuid
     * @return void
     * @throws Exception
     */
    public function deleteUnconfirmedApplication(string $userUuid): void
    {
        global $gDb, $gProfileFields, $gCurrentOrgId;

        $user = new User($gDb, $gProfileFields);
        if (!$user->readDataByUuid($userUuid)) {
            throw new Exception('SYS_INVALID_PAGE_VIEW');
        }

        $sql = 'SELECT COUNT(*) FROM ' . self::getTableName() . ' WHERE pda_usr_id = ? AND pda_org_id = ?';
        if ((int) $gDb->queryPrepared($sql, array((int) $user->getValue('usr_id'), (int) $gCurrentOrgId))->fetchColumn() === 0) {
            throw new Exception('SYS_INVALID_PAGE_VIEW');
        }

        self::deleteUnconfirmedUser((int) $user->getValue('usr_id'));
    }

    /**
     * Löscht alle unbestätigten Anträge, deren Bestätigungslink abgelaufen ist
     *
     * @return int Anzahl der gelöschten Anträge
     * @throws Exception
     */
    public function deleteExpiredApplications(): int
    {
        global $gDb;

        if (!ConfigTable::tableExists(self::getTableName())) {
            return 0;
        }

        $days = max(1, (int) ($this->pPreferences->config['application']['optin_days'] ?? 14));
        $limit = (new \DateTime())->sub(new \DateInterval('P' . $days . 'D'))->format('Y-m-d H:i:s');

        $sql = 'SELECT pda_usr_id FROM ' . self::getTableName() . ' WHERE pda_timestamp < ?';
        $userIds = $gDb->queryPrepared($sql, array($limit))->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($userIds as $usrId) {
            self::deleteUnconfirmedUser((int) $usrId, true, DeletionLogService::REASON_UNCONFIRMED_EXPIRED);
        }

        return count($userIds);
    }

    /**
     * Löscht einen unbestätigten Antragsteller und seinen Eintrag in der Antragstabelle.
     * Zur Sicherheit wird nur ein ungültiger Benutzer gelöscht.
     *
     * @param int $usrId
     * @param bool $record im Verlauf als gelöscht vermerken (nicht beim Entfernen des Plugins oder wenn der Antrag
     *                     wegen einer nicht gesendeten Bestätigungsmail gar nicht zustande kam)
     * @param string $reason Grund für das Löschprotokoll (von Hand gelöscht oder Link abgelaufen)
     * @return void
     * @throws Exception
     */
    private static function deleteUnconfirmedUser(int $usrId, bool $record = true, string $reason = DeletionLogService::REASON_UNCONFIRMED_DELETED): void
    {
        global $gDb, $gProfileFields;

        $gDb->queryPrepared('DELETE FROM ' . self::getTableName() . ' WHERE pda_usr_id = ?', array($usrId));

        $user = new User($gDb, $gProfileFields, $usrId);
        if ((int) $user->getValue('usr_id') > 0 && !$user->getValue('usr_valid')) {
            if ($record) {
                RecordService::decide($usrId, RecordService::STATUS_DELETED, (string) $user->getValue('FIRST_NAME'), (string) $user->getValue('LAST_NAME'));
                // Löschprotokoll: der unbestätigte Kontakt wird gelöscht
                $entry = RecordService::getLatestByUser($usrId, RecordService::STATUS_DELETED);
                if ($entry !== null) {
                    DeletionLogService::logRecord($entry, $reason);
                } else {
                    DeletionLogService::log((int) $GLOBALS['gCurrentOrgId'], null, RecordService::STATUS_DELETED, null, DATETIME_NOW, $reason);
                }
            }
            $user->delete();
        } elseif ($record) {
            // ohne Kontakt nur einen offenen Eintrag schließen
            RecordService::decide($usrId, RecordService::STATUS_DELETED);
        }
    }

    /**
     * Benachrichtigt die berechtigten Rollen über einen neuen Antrag. Sind keine Rollen für die Antragsliste
     * festgelegt, werden die Rollen mit dem Recht "Registrierungen verwalten" benachrichtigt.
     *
     * @param User $user Der neue Antragsteller
     * @return void
     */
    private function notifyAuthorizedRoles(User $user): void
    {
        global $gDb, $gCurrentOrgId;

        try {
            $roleIds = array_filter(array_map('intval', (array) ($this->pPreferences->config['access']['applications'] ?? array())));

            if (count($roleIds) === 0) {
                $sql = 'SELECT rol_id
                          FROM ' . TBL_ROLES . '
                    INNER JOIN ' . TBL_CATEGORIES . '
                            ON cat_id = rol_cat_id
                         WHERE rol_approve_users = true
                           AND rol_valid = true
                           AND cat_org_id = ?';
                $roleIds = $gDb->queryPrepared($sql, array((int) $gCurrentOrgId))->fetchAll(\PDO::FETCH_COLUMN);
            }

            $email = $this->createEmail('notify', $user, array(
                '#applications_link#' => Helper::url('applications.php'),
                '#user_email#' => (string) $user->getValue('EMAIL')
            ));
            if ($email === null) {
                return;
            }

            $recipients = 0;
            foreach ($roleIds as $roleId) {
                $role = new Role($gDb, (int) $roleId);
                if ((int) $role->getValue('rol_id') > 0) {
                    $recipients += $email->addRecipientsByRole($role->getValue('rol_uuid'));
                }
            }

            if ($recipients > 0) {
                $result = $email->sendEmail();
                if ($result !== true) {
                    throw new \RuntimeException(is_string($result) ? $result : 'unknown error');
                }
            }
        } catch (\Throwable $e) {
            $GLOBALS['gLogger']->warning('DeclarationOfMembership: notification could not be sent: ' . $e->getMessage());
        }
    }

    /**
     * Sendet eine E-Mail an den Antragsteller. Fehler beim Versand werden protokolliert und gesammelt,
     * damit sie angezeigt werden können, ohne die Aktion abzubrechen.
     *
     * @param string $type     Art der E-Mail: optin, accept, refuse
     * @param User $user       Empfänger
     * @param array $replaces  Zusätzliche Platzhalter
     * @return bool **true**, wenn die E-Mail gesendet wurde
     */
    private function sendMailToUser(string $type, User $user, array $replaces = array()): bool
    {
        global $gL10n;

        if ((string) $user->getValue('EMAIL') === '') {
            $this->mailErrors[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MAIL_NO_ADDRESS');
            return false;
        }

        try {
            $email = $this->createEmail($type, $user, $replaces);
            if ($email === null) {
                $this->mailErrors[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MAIL_NO_SENDER');
                return false;
            }
            $email->addRecipient((string) $user->getValue('EMAIL'), (string) $user->getValue('FIRST_NAME'), (string) $user->getValue('LAST_NAME'));
            $result = $email->sendEmail();
            if ($result !== true) {
                throw new \RuntimeException(is_string($result) ? $result : 'unknown error');
            }
            return true;
        } catch (\Throwable $e) {
            $GLOBALS['gLogger']->warning('DeclarationOfMembership: mail "' . $type . '" could not be sent: ' . $e->getMessage());
            $this->mailErrors[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_MAIL_NOT_SENT', array((string) $user->getValue('EMAIL')));
            return false;
        }
    }

    /**
     * Erzeugt eine E-Mail mit Betreff und Text der angegebenen Art (ohne Empfänger)
     *
     * @param string $type
     * @param User $user
     * @param array $replaces
     * @return Email|null **null**, wenn keine Absenderadresse festgelegt ist
     * @throws Exception
     */
    private function createEmail(string $type, User $user, array $replaces = array()): ?Email
    {
        global $gSettingsManager, $gCurrentOrganization;

        $senderEmail = $gSettingsManager->getString('mail_sender_email');
        if ($senderEmail === '') {
            $senderEmail = (string) $gCurrentOrganization->getValue('org_email_administrator');
        }
        if ($senderEmail === '') {
            return null;
        }

        $replaces = array_merge(self::getDefaultReplaces($user), $replaces);

        $email = new Email();
        $email->setSender($senderEmail, $gCurrentOrganization->getValue('org_longname'));
        $email->setSubject(StringUtils::strMultiReplace($this->getText($type . '_subject'), $replaces));
        // Zeilenumbruch nach <br> und Absatzende, damit der Textteil der Mail nicht in einer Zeile steht
        $body = StringUtils::strMultiReplace($this->getText($type . '_body'), $replaces);
        $body = (string) preg_replace('/(<br\s*\/?>|<\/p>|<\/div>|<\/li>)(?!\r?\n)/i', "$1\n", $body);
        $email->setText($body);
        $email->setHtmlMail();

        return $email;
    }

    /**
     * Platzhalter, die in allen Texten verwendet werden können
     *
     * @param User $user
     * @return array
     */
    public static function getDefaultReplaces(User $user): array
    {
        global $gCurrentOrganization;

        return array(
            '#user_first_name#' => (string) $user->getValue('FIRST_NAME'),
            '#user_last_name#' => (string) $user->getValue('LAST_NAME'),
            '#organization_name#' => (string) $gCurrentOrganization->getValue('org_longname'),
            '#organization_shortname#' => (string) $gCurrentOrganization->getValue('org_shortname')
        );
    }

    /**
     * Liefert einen Text des Antragsverfahrens. Ist kein eigener Text gespeichert, wird der Standardtext
     * aus der Sprachdatei verwendet.
     *
     * @param string $key z.B. optin_subject, accept_body, confirm_page
     * @return string
     */
    public function getText(string $key): string
    {
        $text = (string) ($this->pPreferences->config['application_texts'][$key] ?? '');
        if (trim(strip_tags($text)) === '') {
            $text = self::getDefaultText($key);
        }
        return $text;
    }

    /**
     * Standardtext aus der Sprachdatei
     *
     * @param string $key
     * @return string
     */
    public static function getDefaultText(string $key): string
    {
        return $GLOBALS['gL10n']->get('PLG_DECLARATION_OF_MEMBERSHIP_TEXT_' . strtoupper($key));
    }

    /**
     * Meldungen über E-Mails, die nicht gesendet werden konnten
     *
     * @return array
     */
    public function getMailErrors(): array
    {
        return $this->mailErrors;
    }

    /**
     * Erzeugt einen eindeutigen Anmeldenamen aus Vor- und Nachname (z.B. max.mustermann, max.mustermann2)
     *
     * @param User $user
     * @return string
     * @throws Exception
     */
    private function createUniqueLoginName(User $user): string
    {
        global $gDb;

        $base = strtolower(trim($user->getValue('FIRST_NAME') . '.' . $user->getValue('LAST_NAME'), '.'));
        $base = strtr($base, array('ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', ' ' => '.'));
        $base = preg_replace('/[^a-z0-9._-]/', '', $base);
        if ($base === '' || $base === null) {
            $base = 'mitglied';
        }

        $loginName = $base;
        $counter = 1;
        $sql = 'SELECT COUNT(*) FROM ' . TBL_USERS . ' WHERE LOWER(usr_login_name) = LOWER(?)';
        while ((int) $gDb->queryPrepared($sql, array($loginName))->fetchColumn() > 0) {
            $counter++;
            $loginName = $base . $counter;
        }

        return $loginName;
    }

    /**
     * Prüft, ob der aktuelle Benutzer die Antragsliste aufrufen darf
     *
     * @param ConfigTable $pPreferences
     * @return bool
     */
    public static function isUserAuthorizedForApplications(ConfigTable $pPreferences): bool
    {
        global $gCurrentUser, $gValidLogin;

        if (!$gValidLogin) {
            return false;
        }

        if ($gCurrentUser->isAdministrator()) {
            return true;
        }

        foreach ((array) ($pPreferences->config['access']['applications'] ?? array()) as $roleId) {
            if ((int) $roleId > 0 && $gCurrentUser->isMemberOfRole((int) $roleId)) {
                return true;
            }
        }

        return false;
    }
}

<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – gemeinsame Hilfsfunktionen
 *
 * Statische Methoden, damit sie nicht mit gleichnamigen Funktionen anderer Plugins kollidieren.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\DeclarationOfMembership;

use Admidio\Infrastructure\Email;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Plugins\PluginRegistry;
use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\Infrastructure\Utils\StringUtils;
use Admidio\Preferences\ValueObject\SettingsManager;
use Admidio\ProfileFields\Entity\ProfileField;
use Admidio\Users\Entity\User;
use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

final class Helper
{
    /** Kennung des Plugins = Name des Plugin-Ordners = com_name_intern */
    public const PLUGIN_ID = 'declarationofmembership';

    /** Bootstrap-Icon des Plugins (Menü, Navigation) */
    public const ICON = 'bi-person-fill-add';

    /**
     * Nur statische Hilfsfunktionen: keine Instanzen
     */
    private function __construct()
    {
    }

    /**
     * Das Plugin-Objekt von Admidio
     */
    public static function plugin(): Plugin
    {
        $plugin = PluginRegistry::get(self::PLUGIN_ID);
        if ($plugin === null) {
            throw new \Admidio\Infrastructure\Exception('SYS_NO_RIGHTS');
        }
        return $plugin;
    }

    /**
     * URL einer Seite unter modules/ (je nach Admidio-Einstellung unter plugins/… oder modules/…)
     *
     * @param string $page Dateiname, z. B. save.php
     * @param array<string,string> $params URL-Parameter
     */
    public static function url(string $page = 'index.php', array $params = array()): string
    {
        $url = self::plugin()->getUrl($page);
        return count($params) > 0 ? SecurityUtils::encodeUrl($url, $params) : $url;
    }

    /**
     * URL einer Datei unter assets/ (mit Versionsparameter gegen veraltete Browser-Caches)
     */
    public static function asset(string $file): string
    {
        return self::plugin()->getAssetUrl($file);
    }

    /**
     * Ordner mit den Smarty-Templates des Plugins
     */
    public static function templateDir(): string
    {
        return (string) self::plugin()->getDirectory(Plugin::DIR_TEMPLATES);
    }

    /**
     * Liest die Konfiguration der aktuellen Organisation. Fehlt sie (Plugin in dieser Organisation
     * zum ersten Mal benutzt) oder stammt sie von einer älteren Version, wird sie ergänzt –
     * vorhandene Einstellungen bleiben dabei erhalten.
     */
    public static function config(): ConfigTable
    {
        $pPreferences = new ConfigTable();
        if ($pPreferences->checkforupdate()) {
            $pPreferences->init();
        }
        $pPreferences->read();
        return $pPreferences;
    }

    /**
     * Besucher ohne Anmeldung: Die Beitrittserklärung wird immer für die in den Einstellungen
     * gewählte Organisation ausgefüllt. Weicht die Organisation der Sitzung ab, wird umgeschaltet.
     */
    public static function switchToRegistrationOrganization(ConfigTable $pPreferences): void
    {
        global $gValidLogin, $gCurrentOrgId, $gCurrentOrganization, $gProfileFields, $gCurrentSession, $gSettingsManager, $gDb;

        if ($gValidLogin) {
            return;
        }

        $regOrgId = (int) $pPreferences->getRegOrgId();
        if ($regOrgId <= 0 || $regOrgId === (int) $gCurrentOrgId) {
            return;
        }

        $gCurrentOrganization->readDataById($regOrgId);
        if ((int) $gCurrentOrganization->getValue('org_id') !== $regOrgId) {
            return;
        }
        $gCurrentOrgId = $regOrgId;

        $gProfileFields->readProfileFields($gCurrentOrgId);

        $gCurrentSession->setValue('ses_org_id', $gCurrentOrgId);
        $gCurrentSession->save();

        $gSettingsManager = new SettingsManager($gDb, $gCurrentOrgId);
    }

    /**
     * Darf der Benutzer die Einstellungen des Plugins bearbeiten?
     * Administratoren immer, sonst Mitglieder der unter „Rollen und Berechtigungen“ gewählten Rollen.
     */
    public static function isUserAuthorizedForPreferences(?ConfigTable $pPreferences = null): bool
    {
        global $gCurrentUser, $gValidLogin;

        if (!$gValidLogin) {
            return false;
        }
        if ($gCurrentUser->isAdministrator()) {
            return true;
        }

        $pPreferences ??= self::config();
        foreach ((array) ($pPreferences->config['access']['preferences'] ?? array()) as $roleId) {
            if ((int) $roleId > 0 && $gCurrentUser->isMemberOfRole((int) $roleId)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Darf der Benutzer das Löschprotokoll lesen und exportieren?
     * Administratoren immer, sonst nur Mitglieder der unter „Rollen und Berechtigungen“ gewählten Datenschutz-Rollen.
     * Die Rollen mit Zugriff auf die Einstellungen oder die Antragsliste dürfen es nicht automatisch.
     */
    public static function isUserAuthorizedForDeletionLog(?ConfigTable $pPreferences = null): bool
    {
        global $gCurrentUser, $gValidLogin;

        if (!$gValidLogin) {
            return false;
        }
        if ($gCurrentUser->isAdministrator()) {
            return true;
        }

        $pPreferences ??= self::config();
        foreach ((array) ($pPreferences->config['access']['privacy'] ?? array()) as $roleId) {
            if ((int) $roleId > 0 && $gCurrentUser->isMemberOfRole((int) $roleId)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Wandelt die Auszeichnungen der Einleitungs-, Schluss- und Infotexte in HTML um:
     * ##URL#Text## → Link, $$ … %% → fett, §§ → Zeilenumbruch.
     * Links sind nur mit http(s), mailto oder relativen Adressen erlaubt.
     */
    public static function createHtml(?string $str): string
    {
        $str = (string) $str;
        if ($str === '') {
            return '';
        }

        $str = (string) preg_replace_callback('=##([^>].*)##=siU', static function (array $match): string {
            $inner = $match[1];
            $cutPos = strpos($inner, '#');
            if ($cutPos === false) {
                return $match[0];
            }
            $url = trim(substr($inner, 0, $cutPos));
            $text = substr($inner, $cutPos + 1);
            if (!preg_match('~^(https?://|mailto:|/|\./|\.\./|[a-z0-9._-]+(\.php|\.html?)?(\?|#|$))~i', $url)) {
                return SecurityUtils::encodeHTML($text);
            }
            return '<a href="' . SecurityUtils::encodeHTML($url) . '" target="_blank" rel="noopener noreferrer">' . $text . '</a>';
        }, $str);

        return str_replace(array('$$', '%%', '§§'), array('<strong>', '</strong>', '<br>'), $str);
    }

    /**
     * Sendet die automatische Antwortmail an den neuen Antragsteller, wenn
     * 1. das Modul aktiviert ist,
     * 2. eine Absender- oder Administrator-E-Mail-Adresse festgelegt ist und
     * 3. der Antragsteller eine E-Mail-Adresse angegeben hat.
     * Ein Fehler beim Versand wird protokolliert, aber nicht gemeldet, weil die Daten bereits gespeichert sind.
     */
    public static function sendAutoreplyMail(ConfigTable $pPreferences, User $user): void
    {
        global $gSettingsManager, $gCurrentOrganization, $gLogger;

        if (empty($pPreferences->config['emailnotification']['access_to_module'])) {
            return;
        }

        $senderEmail = $gSettingsManager->getString('mail_sender_email') !== ''
            ? $gSettingsManager->getString('mail_sender_email')
            : (string) $gCurrentOrganization->getValue('org_email_administrator');
        $receiverEmail = (string) $user->getValue('EMAIL');

        if ($senderEmail === '' || $receiverEmail === '') {
            return;
        }

        try {
            $email = new Email();
            $email->setSender($senderEmail, $gCurrentOrganization->getValue('org_longname'));
            $email->addRecipient($receiverEmail, (string) $user->getValue('FIRST_NAME'), (string) $user->getValue('LAST_NAME'));
            $replaces = array(
                '#user_first_name#' => (string) $user->getValue('FIRST_NAME'),
                '#user_last_name#' => (string) $user->getValue('LAST_NAME'),
                '#organization_name#' => (string) $gCurrentOrganization->getValue('org_longname'),
                '#organization_shortname#' => (string) $gCurrentOrganization->getValue('org_shortname')
            );
            $email->setSubject(StringUtils::strMultiReplace((string) $pPreferences->config['emailnotification']['msg_subject'], $replaces));
            $email->setText(StringUtils::strMultiReplace((string) $pPreferences->config['emailnotification']['msg_body'], $replaces));
            $email->setHtmlMail();
            $result = $email->sendEmail();
            if ($result !== true) {
                throw new \RuntimeException(is_string($result) ? $result : 'unknown error');
            }
        } catch (\Throwable $e) {
            $gLogger->warning('DeclarationOfMembership: automatic reply mail could not be sent: ' . $e->getMessage());
        }
    }

    /**
     * Ist ein Profilfeld in der Beitrittserklärung eine Pflichteingabe? Das ist der Fall, wenn
     * 1. das Feld in den Plugin-Einstellungen unter „Pflichtfelder“ markiert ist oder
     * 2. in Admidio bei „Erforderliche Eingabe“ „Ja“ oder „Nur bei Registrierung und im eigenen Profil“ steht.
     */
    public static function isRequiredFormField(ConfigTable $pPreferences, ProfileField $field): bool
    {
        if (in_array($field->getValue('usf_id'), (array) $pPreferences->config['fields']['required_fields'])) {
            return true;
        }
        $requiredInput = (int) $field->getValue('usf_required_input');
        return $requiredInput === 1 || $requiredInput === 2;
    }

    /**
     * Bereinigt eine Eingabe vor dem Speichern:
     * - einzeilige Felder: geschützte/schmale Leerzeichen, Tabulatoren und unsichtbare Zeichen werden zu
     *   normalen Leerzeichen, mehrere Leerzeichen zu einem, außen getrimmt;
     * - IBAN-Felder: Großbuchstaben, ohne Leerzeichen.
     */
    public static function normalizeValue(ProfileField $field, mixed $value): mixed
    {
        if (!is_string($value) || !in_array($field->getValue('usf_type'), array('TEXT', 'PHONE', 'EMAIL', 'URL', 'NUMBER', 'DECIMAL'), true)) {
            return $value;
        }

        $value = preg_replace('/[\p{Z}\t\x{200B}\x{FEFF}]+/u', ' ', $value) ?? $value;
        $value = trim($value);

        if (self::isIbanField($field)) {
            $value = strtoupper(str_replace(' ', '', $value));
        }
        return $value;
    }

    /**
     * Ist das Profilfeld ein IBAN-Feld (interner Name oder Bezeichnung enthält „IBAN“)?
     */
    public static function isIbanField(ProfileField $field): bool
    {
        return $field->getValue('usf_type') === 'TEXT'
            && (stripos((string) $field->getValue('usf_name_intern'), 'IBAN') !== false
                || stripos((string) $field->getValue('usf_name', 'database'), 'IBAN') !== false);
    }

    /**
     * Prüft die Prüfziffer einer IBAN (ISO 13616, Modulo 97). Erwartet die IBAN ohne Leerzeichen in Großbuchstaben.
     */
    public static function isValidIbanChecksum(string $iban): bool
    {
        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }
        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $remainder = 0;
        foreach (str_split($rearranged) as $char) {
            $digits = ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
            foreach (str_split($digits) as $digit) {
                $remainder = ($remainder * 10 + (int) $digit) % 97;
            }
        }
        return $remainder === 1;
    }

    /**
     * Formatiert eine IBAN in Vierergruppen (DE89 3704 0044 0532 0130 00).
     */
    public static function formatIban(string $iban): string
    {
        return trim(chunk_split($iban, 4, ' '));
    }

    /**
     * Sendet eine JSON-Antwort für die Formulare. <, >, &, ' und " werden als \u-Folgen kodiert, damit die Antwort
     * auch dann kein HTML oder Skript enthalten kann, wenn ein Browser den Typ application/json ignoriert.
     *
     * @param array<string,mixed> $data
     */
    public static function sendJson(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo self::jsonText($data);
    }

    /**
     * @param array<string,mixed> $data
     * @psalm-taint-escape html
     * @psalm-taint-escape has_quotes
     */
    private static function jsonText(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return $json === false ? '{"status":"error","message":""}' : $json;
    }
}

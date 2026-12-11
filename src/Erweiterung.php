<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Erweiterungen, die das Plugin in Admidio anmeldet (siehe plugin.php)
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\DeclarationOfMembership;

use Admidio\Hooks\Hooks;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\Infrastructure\Plugins\PluginPanel;
use AdmidioPlugin\DeclarationOfMembership\Presenter\PreferencesPresenter;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;
use AdmidioPlugin\DeclarationOfMembership\Service\DeletionLogService;
use AdmidioPlugin\DeclarationOfMembership\Service\RecordService;

if (!defined('ADMIDIO_PATH')) {
    exit('This page may not be called directly!');
}

final class Erweiterung
{
    /**
     * ID des Bereichs unter Einstellungen → Erweiterungen.
     * Sie weicht bewusst von der Plugin-ID ab: Der Dialog „Einstellungen“ der Plugin-Verwaltung
     * schickt alle Formulare an Admidio selbst und kann die mehrteiligen Einstellungen dieses
     * Plugins nicht speichern. So bleiben die Einstellungen an einer Stelle, wo sie funktionieren.
     */
    public const PANEL_ID = 'declaration_of_membership';

    /**
     * Nur statische Methoden für die Hooks: keine Instanzen
     */
    private function __construct()
    {
    }

    /**
     * Meldet alle Erweiterungen an (aufgerufen aus plugin.php)
     */
    public static function anmelden(): void
    {
        Hooks::addFilter(PluginPanel::HOOK, array(self::class, 'einstellungsBereich'), 20, 1, Helper::PLUGIN_ID);
        Hooks::addFilter('menu_item_visible', array(self::class, 'menueintragSichtbar'), 20, 3, Helper::PLUGIN_ID);
        Hooks::addFilter('plugin_removal_warnings', array(self::class, 'warnungenBeimEntfernen'), 20, 2, Helper::PLUGIN_ID);
        Hooks::addAction('plugins_loaded', array(self::class, 'abgelaufeneAntraegeLoeschen'), 20, 1, Helper::PLUGIN_ID);
    }

    /**
     * Löscht einmal am Tag die nicht bestätigten Anträge, deren Frist abgelaufen ist, sowie Einträge und Dokumente
     * im Verlauf, deren Löschfrist abgelaufen ist. Sonst geschähe das nur,
     * wenn jemand die Antragsliste oder einen Bestätigungslink aufruft, und die Daten blieben unbegrenzt liegen.
     * Läuft bei jedem Seitenaufruf an, prüft aber nur das Datum einer Markierungsdatei; Fehler stören die Seite nicht.
     * @param mixed $geladen Von Admidio übergebene Liste der geladenen Plugins (nicht verwendet).
     */
    public static function abgelaufeneAntraegeLoeschen(mixed $geladen = null): void
    {
        try {
            $ordner = ADMIDIO_PATH . FOLDER_DATA . '/' . Helper::PLUGIN_ID;
            $markierung = $ordner . '/.abgelaufene-geloescht';
            if (is_file($markierung) && filemtime($markierung) > time() - 86400) {
                return;
            }
            if (!is_dir($ordner)) {
                @mkdir($ordner, 0770, true);
                @file_put_contents($ordner . '/.htaccess', "Require all denied\n");
            }
            @touch($markierung);
            self::bereinigen(DeletionLogService::TRIGGER_DAILY);
        } catch (\Throwable $e) {
            if (isset($GLOBALS['gLogger'])) {
                $GLOBALS['gLogger']->warning('DeclarationOfMembership: expired applications could not be deleted: ' . $e->getMessage());
            }
        }
    }

    /**
     * Bereinigung: abgelaufene unbestätigte Anträge, Einträge und Dokumente mit abgelaufener Löschfrist (alle
     * Organisationen) und alte Einträge des Löschprotokolls. Aufgerufen täglich beim ersten Seitenaufruf, beim
     * Öffnen der Antragsliste und von der Wartungsaufgabe declarationofmembership:cleanup (maintenance:run).
     *
     * @param string $ausloeser Auslöser für das Löschprotokoll (DeletionLogService::TRIGGER_…)
     * @return int Zahl der gelöschten Anträge und Einträge
     * @throws \Admidio\Infrastructure\Exception
     */
    public static function bereinigen(string $ausloeser): int
    {
        DeletionLogService::setTrigger($ausloeser);
        try {
            $anzahl = (new ApplicationService(Helper::config()))->deleteExpiredApplications();
            return $anzahl + RecordService::cleanup();
        } finally {
            DeletionLogService::setTrigger(DeletionLogService::TRIGGER_MANUAL);
        }
    }

    /**
     * Bereich „Beitrittserklärung“ unter Einstellungen → Erweiterungen
     *
     * @param array<int,array<string,mixed>> $panels
     * @return array<int,array<string,mixed>>
     */
    public static function einstellungsBereich(array $panels): array
    {
        global $gL10n;

        $panels[] = array(
            'id' => self::PANEL_ID,
            'title' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_NAME'),
            'icon' => Helper::ICON,
            'section' => PluginPanel::SECTION_DEFAULT,
            'sequence' => 50,
            'subcards' => true,
            'create' => array(PreferencesPresenter::class, 'createPanel')
        );
        return $panels;
    }

    /**
     * Sichtbarkeit des eigenen Menüeintrags. Mit der Einstellung „Besucher ohne Anmeldung und berechtigte
     * Rollen“ sehen ihn nicht angemeldete Besucher (zum Antrag stellen), Administratoren, die Rollen unter
     * „Rollen und Berechtigungen“ (auch die Datenschutz-Rollen für das Löschprotokoll) und die zusätzlich gewählten Rollen – angemeldete Mitglieder sonst nicht. Ohne diese
     * Einstellung gelten die Rechte aus der Menüverwaltung von Admidio unverändert.
     */
    public static function menueintragSichtbar(bool $sichtbar, int $menuId, string $komponente): bool
    {
        global $gValidLogin, $gCurrentUser;

        if (strcasecmp($komponente, Helper::PLUGIN_ID) !== 0) {
            return $sichtbar;
        }

        try {
            $config = Helper::config();
            if ((int) ($config->config['options']['menu_visibility'] ?? 0) !== 1) {
                return $sichtbar;
            }
            if (!$gValidLogin) {
                return true;
            }
            if (Helper::isUserAuthorizedForPreferences($config) || ApplicationService::isUserAuthorizedForApplications($config)
                || Helper::isUserAuthorizedForDeletionLog($config)) {
                return true;
            }
            foreach ((array) ($config->config['options']['menu_roles'] ?? array()) as $rolId) {
                if ((int) $rolId > 0 && $gCurrentUser->isMemberOfRole((int) $rolId)) {
                    return true;
                }
            }
            return false;
        } catch (\Throwable) {
            return $sichtbar;
        }
    }

    /**
     * Hinweis in Administration → Erweiterungen, bevor das Plugin entfernt wird
     *
     * @param array<int,string> $warnungen
     * @return array<int,string>
     */
    public static function warnungenBeimEntfernen(array $warnungen, Plugin $plugin): array
    {
        global $gL10n;

        if ($plugin->id === Helper::PLUGIN_ID) {
            $warnungen[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_REMOVAL_WARNING');
            try {
                $dokumente = RecordService::countDocuments();
                if ($dokumente > 0) {
                    $warnungen[] = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_REMOVAL_WARNING_DOCUMENTS', array((string) $dokumente));
                }
            } catch (\Throwable) {
            }
        }
        return $warnungen;
    }
}

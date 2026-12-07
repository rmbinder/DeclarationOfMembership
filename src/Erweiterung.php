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

    private function __construct()
    {
    }

    /**
     * Meldet alle Erweiterungen an (aufgerufen aus plugin.php)
     */
    public static function anmelden(): void
    {
        Hooks::addFilter(PluginPanel::HOOK, array(self::class, 'einstellungsBereich'), 20, 1, Helper::PLUGIN_ID);
        Hooks::addFilter('plugin_removal_warnings', array(self::class, 'warnungenBeimEntfernen'), 20, 2, Helper::PLUGIN_ID);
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
        }
        return $warnungen;
    }
}

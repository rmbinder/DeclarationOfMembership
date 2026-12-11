<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Löschprotokoll
 *
 * Zeigt alle Löschungen von Antragsdaten der aktuellen Organisation (ohne personenbezogene Daten der
 * Antragsteller) und exportiert sie als CSV. Nur für Administratoren und die Datenschutz-Rollen
 * (Einstellungen → Berechtigungen). Datenschutz-Rollen sehen hier nur das Protokoll, keine Anträge.
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 *
 * Parameters:
 *
 * mode : html (Default) - Protokoll anzeigen
 *        csv            - Protokoll als CSV-Datei herunterladen
 *
 ***********************************************************************************************
 */
use Admidio\Infrastructure\Exception;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;
use AdmidioPlugin\DeclarationOfMembership\Service\DeletionLogService;

try {
    require_once(__DIR__ . '/../../../system/common.php');
    require(__DIR__ . '/../../../system/login_valid.php');

    $getMode = admFuncVariableIsValid($_GET, 'mode', 'string', array('defaultValue' => 'html', 'validValues' => array('html', 'csv')));

    $pPreferences = Helper::config();
    if (!Helper::isUserAuthorizedForDeletionLog($pPreferences)) {
        throw new Exception('SYS_NO_RIGHTS');
    }

    $logYears = max(1, (int) ($pPreferences->config['records']['log_years'] ?? DeletionLogService::DEFAULT_LOG_YEARS));
    // alte Einträge vor der Anzeige entfernen, damit nichts über die Frist hinaus sichtbar bleibt
    DeletionLogService::prune();

    $rows = array();
    foreach (DeletionLogService::getEntries($getMode === 'csv' ? 0 : 500) as $entry) {
        $rows[] = array(
            'time' => pdmFormatDateTime((string) $entry['pdl_timestamp']),
            'number' => $entry['pdl_record_id'] !== null ? (string) (int) $entry['pdl_record_id'] : '',
            'status' => pdmStatusLabel((string) $entry['pdl_status']),
            'received' => pdmFormatMonth($entry['pdl_received']),
            'decided' => pdmFormatMonth($entry['pdl_decided']),
            'reason' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_REASON_' . strtoupper((string) $entry['pdl_reason'])),
            'period' => pdmFormatPeriod($entry['pdl_period']),
            'paper' => DeletionLogService::isTrue($entry['pdl_paper']) ? $gL10n->get('SYS_YES') : $gL10n->get('SYS_NO'),
            'document' => DeletionLogService::isTrue($entry['pdl_document']) ? $gL10n->get('SYS_YES') : $gL10n->get('SYS_NO'),
            'trigger' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_TRIGGER_' . strtoupper((string) $entry['pdl_trigger']))
        );
    }

    $columns = array(
        'time' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_TIME'),
        'number' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_NUMBER'),
        'status' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_STATUS'),
        'received' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_RECEIVED'),
        'decided' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_DECIDED'),
        'reason' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_REASON'),
        'period' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_PERIOD'),
        'paper' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_PAPER_APPLICATION'),
        'document' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_DOCUMENT'),
        'trigger' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_TRIGGER')
    );

    if ($getMode === 'csv') {
        // CSV für Tabellenkalkulationen: UTF-8 mit BOM, Semikolon als Trennzeichen
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_values($columns), ';', '"', '');
        foreach ($rows as $row) {
            // Werte, die eine Tabellenkalkulation als Formel lesen würde, entschärfen
            fputcsv($out, array_map(static fn($v): string => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : (string) $v, array_values($row)), ';', '"', '');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="deletion-log-' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        echo $csv;
        exit();
    }

    $headline = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_LOG');
    $gNavigation->addUrl(CURRENT_URL, $headline);

    $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership_deletion_log', $headline);
    $page->addTemplateFolder(Helper::templateDir());
    $page->addCssFile(Helper::asset('app.css'));
    $page->addPageFunctionsMenuItem('menu_item_pdm_log_csv', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_LOG_EXPORT_CSV'),
        Helper::url('deletion_log.php', array('mode' => 'csv')), 'bi-filetype-csv');
    // Genehmiger kommen von hier zurück zur Antragsliste; Datenschutz-Rollen sehen diesen Knopf nicht
    if (ApplicationService::isUserAuthorizedForApplications($pPreferences)) {
        $page->addPageFunctionsMenuItem('menu_item_pdm_applications', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_APPLICATIONS'),
            Helper::url('applications.php'), 'bi-person-check');
    }

    $page->assignSmartyVariable('pdmLogColumns', $columns);
    $page->assignSmartyVariable('pdmLogRows', $rows);
    $page->assignSmartyVariable('pdmLogTotal', DeletionLogService::count());
    $page->assignSmartyVariable('pdmLogDesc', $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_DELETION_LOG_PAGE_DESC', array((string) $logYears)));
    $page->addHtmlByTemplate('deletion.log.plugin.declarationofmembership.tpl');
    $page->show();
} catch (Throwable $e) {
    handleException($e);
}

/**
 * Datum und Uhrzeit im Format der Einstellungen von Admidio
 */
function pdmFormatDateTime(string $value): string
{
    global $gSettingsManager;

    return (new \DateTime($value))->format($gSettingsManager->getString('system_date') . ' ' . $gSettingsManager->getString('system_time'));
}

/**
 * Monat (YYYY-MM) als MM.YYYY bzw. MM/YYYY
 */
function pdmFormatMonth(mixed $value): string
{
    if ($value === null || !preg_match('/^(\d{4})-(\d{2})$/', (string) $value, $m)) {
        return '';
    }
    return $m[2] . (str_contains($GLOBALS['gSettingsManager']->getString('system_date'), '.') ? '.' : '/') . $m[1];
}

/**
 * Frist (z. B. 3Y oder 3M) lesbar
 */
function pdmFormatPeriod(mixed $value): string
{
    global $gL10n;

    if ($value === null || !preg_match('/^(\d+)([YM])$/', (string) $value, $m)) {
        return '';
    }
    return $gL10n->get($m[2] === 'Y' ? 'PLG_DECLARATION_OF_MEMBERSHIP_LOG_PERIOD_YEARS' : 'PLG_DECLARATION_OF_MEMBERSHIP_LOG_PERIOD_MONTHS', array($m[1]));
}

/**
 * Status des Antrags lesbar
 */
function pdmStatusLabel(string $status): string
{
    global $gL10n;

    return match ($status) {
        'accepted' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TAB_ACCEPTED'),
        'refused' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TAB_REFUSED'),
        'deleted' => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_STATUS_DELETED'),
        default => $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_TAB_OPEN')
    };
}

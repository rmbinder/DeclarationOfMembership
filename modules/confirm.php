<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – Bestätigung eines Antrags über den Link aus der Opt-in-Mail
 *
 * Der Link aus der E-Mail (GET) zeigt nur eine Seite mit dem Button „Antrag jetzt bestätigen“.
 * Erst der Klick (POST) bestätigt den Antrag. Mailscanner und Linkvorschauen, die Links vorab
 * aufrufen, können einen Antrag dadurch nicht versehentlich bestätigen.
 *
 * Parameter (GET oder POST): user_uuid, token
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use Admidio\Infrastructure\Utils\SecurityUtils;
use Admidio\Infrastructure\Utils\StringUtils;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\ApplicationService;

try {
    require_once(__DIR__ . '/../../../system/common.php');

    $isPost = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST');
    $source = $isPost ? $_POST : $_GET;

    $userUuid = admFuncVariableIsValid($source, 'user_uuid', 'uuid');
    $token = admFuncVariableIsValid($source, 'token', 'string');

    Helper::switchToRegistrationOrganization(Helper::config());
    $pPreferences = Helper::config();

    $applicationService = new ApplicationService($pPreferences);
    $confirmation = $applicationService->getConfirmationState($userUuid, $token);

    if ($confirmation['state'] === 'confirmed') {
        $gMessage->setForwardUrl($gHomepage);
        $gMessage->show($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CONFIRMATION_ALREADY_DONE'));
        // => EXIT
    }
    if ($confirmation['state'] !== 'pending') {
        $gMessage->setForwardUrl($gHomepage);
        $gMessage->show($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CONFIRMATION_INVALID'));
        // => EXIT
    }

    if ($isPost) {
        $user = $applicationService->confirmApplication($userUuid, $token);

        // beim Opt-in wird die automatische Antwortmail erst jetzt gesendet
        Helper::sendAutoreplyMail($pPreferences, $user);

        $gMessage->setForwardUrl($gHomepage);
        $gMessage->show(StringUtils::strMultiReplace(
            $applicationService->getText('confirm_page'),
            array_map(static fn($v): string => SecurityUtils::encodeHTML((string) $v), ApplicationService::getDefaultReplaces($user))
        ));
        // => EXIT
    }

    // Aufruf des Links aus der E-Mail: Seite mit Bestätigungs-Button
    $user = $confirmation['user'];
    $headline = $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CONFIRM_HEADLINE');

    $page = PagePresenter::withHtmlIDAndHeadline('adm_declaration_of_membership_confirm', $headline);
    $page->addCssFile(Helper::asset('app.css'));
    $escape = static fn($value): string => SecurityUtils::encodeHTML((string) $value);

    $text = StringUtils::strMultiReplace(
        $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CONFIRM_QUESTION'),
        array_map($escape, ApplicationService::getDefaultReplaces($user))
    );

    $page->addHtml('
        <div class="card admidio-field-group">
            <div class="card-body">
                <p>' . $text . '</p>
                <form method="post" action="' . $escape(Helper::url('confirm.php')) . '">
                    <input type="hidden" name="user_uuid" value="' . $escape($userUuid) . '">
                    <input type="hidden" name="token" value="' . $escape($token) . '">
                    <button type="submit" class="btn btn-primary py-2 px-4" id="pdm_confirm_button">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i>' . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_CONFIRM_BUTTON') . '
                    </button>
                </form>
            </div>
        </div>');

    // Doppelklick verhindern
    $page->addJavascript('
        $("#pdm_confirm_button").closest("form").on("submit", function () {
            $("#pdm_confirm_button").prop("disabled", true);
        });', true);

    $page->show();
} catch (Throwable $e) {
    handleException($e);
}

<?php
/**
 ***********************************************************************************************
 * Beitrittserklärung – liefert eine neue ALTCHA-Aufgabe (JSON) für das unsichtbare Widget
 *
 * @copyright The Admidio Team
 * @see https://www.admidio.org/
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

use AdmidioPlugin\DeclarationOfMembership\Helper;
use AdmidioPlugin\DeclarationOfMembership\Service\SpamProtection;

require_once(__DIR__ . '/../../../system/common.php');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

try {
    $spamProtection = new SpamProtection(Helper::config());
    if (!$spamProtection->isAltchaEnabled()) {
        http_response_code(404);
        echo json_encode(array('error' => 'not enabled'));
        exit();
    }

    echo json_encode($spamProtection->createChallenge(), JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    $gLogger->error('DeclarationOfMembership: ALTCHA challenge could not be created: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(array('error' => 'challenge could not be created'));
}

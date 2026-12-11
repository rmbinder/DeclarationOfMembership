<?php
/**
 ***********************************************************************************************
 * Schutz der Beitrittserklärung vor automatisierten Eingaben (Bots)
 *
 * - ALTCHA: unsichtbarer Proof-of-Work. Der Browser löst im Hintergrund eine Rechenaufgabe, der Server prüft
 *   die Lösung. Jede Aufgabe gilt nur einmal und nur in der Sitzung, in der sie ausgegeben wurde (Replay-Schutz).
 *   Es werden keine Daten an Dritte übertragen (Bibliotheken liegen im Plugin unter libs/).
 * - Bildcaptcha von Admidio (Einstellung "Captcha" der Admidio-Registrierung)
 * - immer zusätzlich: ein für Menschen unsichtbares Honeypot-Feld, eine Mindestzeit zum Ausfüllen und eine
 *   Obergrenze für Anträge je Absender und insgesamt pro Stunde (gegen Massenversand über die Mails des Antrags)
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


use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Utils\SecurityUtils;
use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\VerifySolutionOptions;
use AdmidioPlugin\DeclarationOfMembership\Config\ConfigTable;
use AdmidioPlugin\DeclarationOfMembership\Helper;

class SpamProtection
{
    public const MODE_ALTCHA = 'altcha';
    public const MODE_ADMIDIO = 'admidio';

    /** Name des Honeypot-Feldes (für Menschen unsichtbar, Bots füllen es oft aus) */
    public const HONEYPOT_FIELD = 'homepage_url';

    /** Name des Feldes mit der ALTCHA-Lösung */
    public const ALTCHA_FIELD = 'altcha';

    /** Mindestzeit in Sekunden zwischen Aufruf und Absenden des Formulars */
    public const MIN_FILL_SECONDS = 3;

    /** Gültigkeit einer ALTCHA-Aufgabe in Sekunden */
    public const CHALLENGE_LIFETIME = 3600;

    /** höchstens so viele Anträge je Absender (IP-Adresse) pro Stunde */
    public const RATE_LIMIT_SENDER = 5;

    /** höchstens so viele Anträge insgesamt pro Stunde */
    public const RATE_LIMIT_TOTAL = 50;

    /** Schwierigkeit: PBKDF2-Iterationen pro Versuch und Bereich der Versuche */
    private const ALTCHA_COST = 1000;
    private const ALTCHA_COUNTER_MIN = 1500;
    private const ALTCHA_COUNTER_MAX = 4000;

    private const SESSION_CHALLENGES = 'pdm_altcha_challenges';
    private const SESSION_FORM_START = 'pdm_form_start';

    private ConfigTable $pPreferences;

    /** Nonce der in diesem Aufruf erfolgreich geprüften ALTCHA-Aufgabe */
    private string $verifiedNonce = '';

    public function __construct(ConfigTable $pPreferences)
    {
        $this->pPreferences = $pPreferences;
        self::registerAutoloader();
    }

    /**
     * Autoloader für die mitgelieferte ALTCHA-PHP-Bibliothek (libs/altcha-php)
     */
    public static function registerAutoloader(): void
    {
        static $registered = false;
        if ($registered) {
            return;
        }
        $registered = true;

        spl_autoload_register(static function (string $className): void {
            $prefix = 'AltchaOrg\\Altcha\\';
            if (strncmp($prefix, $className, strlen($prefix)) !== 0) {
                return;
            }
            $file = dirname(__DIR__, 2) . '/libs/altcha-php/src/' . str_replace('\\', '/', substr($className, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
        });
    }

    /**
     * Gewählter Schutz: altcha oder admidio (Bildcaptcha von Admidio, wenn dort aktiviert)
     */
    public function getMode(): string
    {
        return ($this->pPreferences->config['options']['captcha'] ?? self::MODE_ALTCHA) === self::MODE_ADMIDIO
            ? self::MODE_ADMIDIO
            : self::MODE_ALTCHA;
    }

    /**
     * ALTCHA wird verwendet, wenn es eingestellt ist – und auch dann, wenn das Bildcaptcha gewählt, in Admidio
     * aber ausgeschaltet ist. Sonst blieben nur Honeypot und Mindestzeit, und die halten Bots kaum auf.
     */
    public function isAltchaEnabled(): bool
    {
        global $gSettingsManager;

        if ($this->getMode() === self::MODE_ALTCHA) {
            return true;
        }
        return !isset($gSettingsManager) || !$gSettingsManager->getBool('captcha_enabled');
    }

    /**
     * Geheimer Schlüssel für die Signatur der ALTCHA-Aufgaben. Wird beim ersten Bedarf zufällig erzeugt und
     * in der Konfiguration gespeichert.
     *
     * @return string
     * @throws Exception
     */
    private function getSecret(): string
    {
        $secret = (string) ($this->pPreferences->config['options']['altcha_secret'] ?? '');
        if (strlen($secret) < 32) {
            $secret = SecurityUtils::getRandomString(64);
            $this->pPreferences->config['options']['altcha_secret'] = $secret;
            $this->pPreferences->save();
        }
        return $secret;
    }

    /**
     * Erzeugt eine neue ALTCHA-Aufgabe und merkt sie sich in der Sitzung
     *
     * @return array Aufgabe im Format, das das ALTCHA-Widget erwartet
     * @throws Exception
     */
    public function createChallenge(): array
    {
        $altcha = new Altcha($this->getSecret());
        $expiresAt = time() + self::CHALLENGE_LIFETIME;

        $challenge = $altcha->createChallenge(new CreateChallengeOptions(
            algorithm: new Pbkdf2(),
            cost: self::ALTCHA_COST,
            counter: random_int(self::ALTCHA_COUNTER_MIN, self::ALTCHA_COUNTER_MAX),
            expiresAt: $expiresAt
        ));

        // ausgegebene Aufgaben in der Sitzung merken (höchstens 20, abgelaufene entfernen)
        $challenges = $_SESSION[self::SESSION_CHALLENGES] ?? array();
        $challenges = array_filter($challenges, static function ($expires) {
            return $expires > time();
        });
        $challenges[$challenge->parameters->nonce] = $expiresAt;
        $_SESSION[self::SESSION_CHALLENGES] = array_slice($challenges, -20, null, true);

        return $challenge->toArray();
    }

    /**
     * Merkt sich den Zeitpunkt, an dem das Formular ausgegeben wurde
     */
    public function startForm(): void
    {
        $_SESSION[self::SESSION_FORM_START] = time();
    }

    /**
     * HTML für Honeypot und (falls aktiviert) das unsichtbare ALTCHA-Widget
     *
     * @return string
     */
    public function getFormHtml(): string
    {
        global $gL10n;

        $html = '<div class="pdm-hp-field" aria-hidden="true">'
            . '<label for="' . self::HONEYPOT_FIELD . '">Homepage</label>'
            . '<input type="text" id="' . self::HONEYPOT_FIELD . '" name="' . self::HONEYPOT_FIELD . '" value="" tabindex="-1" autocomplete="off" />'
            . '</div>';

        if ($this->isAltchaEnabled()) {
            $challengeUrl = Helper::url('altcha_challenge.php');
            $html .= '<altcha-widget id="pdm_altcha" name="' . self::ALTCHA_FIELD . '" challenge="' . SecurityUtils::encodeHTML($challengeUrl) . '"'
                . ' display="invisible" auto="onload" language="' . SecurityUtils::encodeHTML(substr($gL10n->getLanguage(), 0, 2)) . '"'
                . '></altcha-widget>';
        }
        $html .= '<div id="pdm_altcha_status" class="form-text mb-3" role="status" aria-live="polite" style="display:none;">'
            . '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
            . $gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_CHECK_RUNNING') . '</div>';

        return $html;
    }

    /**
     * JavaScript: Absenden erst, wenn die unsichtbare Prüfung fertig ist
     *
     * @return string
     */
    public function getFormJavascript(): string
    {
        global $gL10n;

        $minMs = (self::MIN_FILL_SECONDS + 1) * 1000;
        $altcha = $this->isAltchaEnabled() ? 'true' : 'false';

        return '
            (function () {
                var hp = document.getElementById("' . self::HONEYPOT_FIELD . '");
                if (!hp) { return; }
                var form = hp.closest("form");
                var widget = document.getElementById("pdm_altcha");
                var useAltcha = ' . $altcha . ' && !!widget;
                var loadedAt = Date.now();
                var waiting = false;
                var timerRunning = false;
                var status = $("#pdm_altcha_status");
                function payload() {
                    var input = form.querySelector("input[name=\'' . self::ALTCHA_FIELD . '\']");
                    return input ? input.value : "";
                }
                function doSubmit() {
                    if (typeof form.requestSubmit === "function") { form.requestSubmit(); } else { form.submit(); }
                }
                if (useAltcha) {
                    widget.addEventListener("statechange", function (ev) {
                        var state = ev.detail && ev.detail.state;
                        if (state === "verified" && waiting && !timerRunning) {
                            waiting = false;
                            status.hide();
                            doSubmit();
                        } else if (state === "error" || state === "expired") {
                            if (waiting) {
                                status.text(' . json_encode($gL10n->get('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_CHECK_FAILED')) . ').show();
                                waiting = false;
                            }
                            if (state === "expired" && typeof widget.verify === "function") { widget.verify(); }
                        }
                    });
                }
                function othersValid() {
                    for (var i = 0; i < form.elements.length; i++) {
                        var el = form.elements[i];
                        if (widget && widget.contains(el)) { continue; }
                        if (typeof el.checkValidity === "function" && !el.checkValidity()) { return false; }
                    }
                    return true;
                }
                // Der Klick auf "Abschicken" (auch per Enter-Taste) wird vor der Browser-Validierung abgefangen,
                // damit die noch laufende unsichtbare Prüfung nicht als fehlendes Pflichtfeld gemeldet wird.
                function intercept(ev) {
                    if (waiting) { ev.preventDefault(); ev.stopImmediatePropagation(); return; }
                    if (!othersValid()) { return; }
                    var rest = ' . $minMs . ' - (Date.now() - loadedAt);
                    var pending = useAltcha && payload() === "";
                    if (rest <= 0 && !pending) { return; }
                    ev.preventDefault(); ev.stopImmediatePropagation();
                    waiting = true; timerRunning = true; status.show();
                    setTimeout(function () {
                        timerRunning = false;
                        if (useAltcha && payload() === "") {
                            // Prüfung läuft noch: nach der Prüfung automatisch absenden (siehe statechange)
                            if (typeof widget.verify === "function" && (!widget.getState || widget.getState() !== "verifying")) { widget.verify(); }
                            return;
                        }
                        waiting = false; status.hide(); doSubmit();
                    }, Math.max(rest, 0));
                }
                form.querySelectorAll("button[type=submit], input[type=submit]").forEach(function (btn) {
                    btn.addEventListener("click", intercept, true);
                });
                form.addEventListener("submit", function (ev) {
                    if (waiting) { ev.preventDefault(); ev.stopImmediatePropagation(); }
                }, true);
            })();';
    }

    /**
     * Prüft Honeypot, Mindestzeit und (falls aktiviert) die ALTCHA-Lösung. Wirft eine Exception, wenn die
     * Eingabe vermutlich von einem Bot stammt.
     *
     * @param array $postData
     * @return void
     * @throws Exception
     */
    public function check(array $postData): void
    {
        global $gLogger;

        // Honeypot: ein Mensch sieht dieses Feld nicht und füllt es deshalb nicht aus
        if (trim((string) ($postData[self::HONEYPOT_FIELD] ?? '')) !== '') {
            $gLogger->notice('DeclarationOfMembership: honeypot field filled, submission rejected');
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_REJECTED');
        }

        // Mindestzeit: zwischen Aufruf und Absenden liegen bei Menschen mehr als ein paar Sekunden
        $formStart = (int) ($_SESSION[self::SESSION_FORM_START] ?? 0);
        if ($formStart === 0 || time() - $formStart < self::MIN_FILL_SECONDS) {
            $gLogger->notice('DeclarationOfMembership: form submitted without form start or too fast, submission rejected');
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_REJECTED');
        }

        if ($this->isAltchaEnabled()) {
            $this->verifyAltcha((string) ($postData[self::ALTCHA_FIELD] ?? ''));
        }

        $this->checkRateLimit();
    }

    /**
     * Name der Tabelle für die Obergrenze (nur Prüfsummen der IP-Adressen und Zeitpunkte, höchstens eine Stunde)
     */
    public static function getRateLimitTableName(): string
    {
        return TABLE_PREFIX . '_plugin_pdm_rate_limit';
    }

    /**
     * Legt die Tabelle für die Obergrenze an, falls sie fehlt (MySQL und PostgreSQL). Bei einer neuen Installation
     * kommt sie aus db_scripts/install.sql; diese Methode brauchen nur die Update-Schritte.
     */
    public static function createRateLimitTable(): void
    {
        global $gDb;

        if (ConfigTable::tableExists(self::getRateLimitTableName())) {
            return;
        }
        $mysql = $gDb->getEngine() !== \Admidio\Infrastructure\Database::PDO_ENGINE_PGSQL;
        $gDb->queryPrepared('CREATE TABLE ' . self::getRateLimitTableName() . ' (
                prl_hash        varchar(64)     NOT NULL,
                prl_timestamp   timestamp       NOT NULL)'
            . ($mysql ? ' ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci' : ''));
    }

    /**
     * Prüfsumme der IP-Adresse des Absenders. Mit dem geheimen Schlüssel des Plugins gebildet, damit sich die
     * IP-Adresse aus der Tabelle nicht zurückrechnen lässt.
     */
    private function senderHash(): string
    {
        return hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $this->getSecret());
    }

    /**
     * Obergrenze: höchstens RATE_LIMIT_SENDER Anträge je Absender (IP-Adresse) und RATE_LIMIT_TOTAL Anträge
     * insgesamt in der letzten Stunde. Jeder Antrag verschickt eine E-Mail an eine frei eingegebene Adresse;
     * ohne Obergrenze ließe sich der Mailserver des Vereins zum Zumüllen fremder Postfächer missbrauchen.
     */
    private function checkRateLimit(): void
    {
        global $gDb, $gLogger;

        $table = self::getRateLimitTableName();
        $since = date('Y-m-d H:i:s', time() - 3600);
        $gDb->queryPrepared('DELETE FROM ' . $table . ' WHERE prl_timestamp < ?', array($since));

        $total = (int) $gDb->queryPrepared('SELECT COUNT(*) FROM ' . $table, array())->fetchColumn();
        $sender = (int) $gDb->queryPrepared('SELECT COUNT(*) FROM ' . $table . ' WHERE prl_hash = ?', array($this->senderHash()))->fetchColumn();
        if ($sender >= self::RATE_LIMIT_SENDER || $total >= self::RATE_LIMIT_TOTAL) {
            $gLogger->notice('DeclarationOfMembership: rate limit reached (' . ($sender >= self::RATE_LIMIT_SENDER ? 'sender' : 'total') . '), submission rejected');
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_RATE_LIMIT');
        }
    }

    /**
     * Gespeicherten Antrag für die Obergrenze zählen
     */
    private function recordSubmission(): void
    {
        global $gDb;

        $gDb->queryPrepared(
            'INSERT INTO ' . self::getRateLimitTableName() . ' (prl_hash, prl_timestamp) VALUES (?, ?)',
            array($this->senderHash(), date('Y-m-d H:i:s'))
        );
    }

    /**
     * Entwertet die geprüfte ALTCHA-Aufgabe und das Formular nach dem erfolgreichen Speichern, damit dieselbe Lösung
     * nicht ein weiteres Mal verwendet werden kann
     */
    public function markUsed(): void
    {
        $this->recordSubmission();

        if ($this->verifiedNonce !== '') {
            unset($_SESSION[self::SESSION_CHALLENGES][$this->verifiedNonce]);
            $this->verifiedNonce = '';
        }
        unset($_SESSION[self::SESSION_FORM_START]);
    }

    /**
     * Prüft die ALTCHA-Lösung: Signatur, Lösung, Ablaufzeit und dass die Aufgabe in dieser Sitzung ausgegeben und
     * noch nicht verwendet wurde
     *
     * @param string $payload Base64-kodierte Lösung aus dem Widget
     * @return void
     * @throws Exception
     */
    private function verifyAltcha(string $payload): void
    {
        global $gLogger;

        if ($payload === '') {
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_CHECK_MISSING');
        }

        try {
            $decoded = json_decode((string) base64_decode($payload, true), true);
            $nonce = (string) ($decoded['challenge']['parameters']['nonce'] ?? '');

            $challenges = $_SESSION[self::SESSION_CHALLENGES] ?? array();
            if ($nonce === '' || !isset($challenges[$nonce])) {
                throw new \RuntimeException('unknown or already used challenge');
            }

            $altcha = new Altcha($this->getSecret());
            $result = $altcha->verifySolution(new VerifySolutionOptions(
                payload: $payload,
                algorithm: new Pbkdf2()
            ));

            if (!$result->verified) {
                throw new \RuntimeException('verification failed' . ($result->expired ? ' (expired)' : ''));
            }

            // die Aufgabe wird erst nach dem erfolgreichen Speichern entwertet (markUsed), damit nach einem
            // Eingabefehler und "Zurück" erneut abgeschickt werden kann
            $this->verifiedNonce = $nonce;
        } catch (Exception $e) {
            throw $e;
        } catch (\Throwable $e) {
            $gLogger->notice('DeclarationOfMembership: ALTCHA check failed: ' . $e->getMessage());
            throw new Exception('PLG_DECLARATION_OF_MEMBERSHIP_SPAM_CHECK_MISSING');
        }
    }
}

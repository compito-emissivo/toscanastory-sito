<?php
/**
 * Toscana Story · riceve dal sito (js/visite.js) una visita, il tocco su un contatto o un cambio di lingua, e aggiorna i totali.
 *
 * Quello che arriva dal browser serve solo a scegliere a quali totali sommare e poi si butta.
 * L'indirizzo IP non viene letto. La risposta è sempre vuota.
 */
declare(strict_types=1);
ini_set('display_errors', '0');

require_once __DIR__ . '/access.php';

header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
http_response_code(204);

$userAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');

// Non si contano: richieste che partono da altri siti e robot
if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin' || Counter::isBot($userAgent)) {
    exit;
}
// Nemmeno i titolari e chi lavora al sito. Il loro cookie riparte da capo, così vale finché tornano almeno una volta l'anno
if (Access::isExcluded()) {
    Access::exclude();
    exit;
}

const LANGUAGES = ['en', 'it', 'ko'];

/** Legge un valore mandato dal browser: vale solo se è fra quelli previsti. */
function choice(string $name, array $allowed): ?string
{
    $value = $_POST[$name] ?? null;
    return in_array($value, $allowed, true) ? $value : null;
}

/** Legge un testo libero (fuso orario, sito di provenienza): lo controlla Counter. */
function text(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? substr($value, 0, 100) : '';
}

$language = choice('language', LANGUAGES);
$before   = choice('before', LANGUAGES);
$device   = choice('device', ['phone', 'tablet', 'computer']);
$contact  = choice('contact', ['whatsapp', 'phone', 'email', 'instagram']);

if ($contact !== null) {
    Counter::add(['contact' => $contact]);
} elseif ($language !== null && $before !== null) {
    Counter::move('language', $before, $language);
} elseif ($language !== null && $device !== null) {
    Counter::add([
        'country'  => Counter::country(text('timezone')),
        'device'   => $device,
        'source'   => Counter::source(text('from'), $userAgent),
        'language' => $language,
    ], true);
}

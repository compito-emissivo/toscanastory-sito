<?php
/**
 * Toscana Story · invio del modulo contatti.
 * Riceve i dati dal modulo (POST), li controlla e li invia per email a ciao@toscanastory.com.
 * Pensato per Aruba Hosting Windows (funzione mail() di PHP 8.2). Nessuna libreria esterna.
 */
declare(strict_types=1);

date_default_timezone_set('Europe/Rome');

// ---------- Configurazione ----------
const MAIL_TO   = 'ciao@toscanastory.com';
const MAIL_FROM = 'ciao@toscanastory.com';   // su Aruba il mittente deve essere una casella del dominio
const MIN_SECONDS = 3;                        // invii più rapidi di così sono quasi sempre bot
const PAGES = [
    'en' => ['thanks' => '/thanks/', 'back' => '/#lets-talk'],
    'it' => ['thanks' => '/it/grazie/', 'back' => '/it/#lets-talk'],
];

// ---------- Solo richieste POST ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

/** Legge un campo di testo, lo ripulisce e lo taglia alla lunghezza massima. */
function field(string $name, int $max = 200): string
{
    $value = trim((string)($_POST[$name] ?? ''));
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    return mb_substr($value, 0, $max);
}

/** Toglie gli a capo: impedisce di aggiungere intestazioni email false. */
function one_line(string $value): string
{
    return trim(str_replace(["\r", "\n"], ' ', $value));
}

/** Aggiunge 1 alle richieste nella pagina dei numeri. La richiesta è già partita: un problema qui non deve fermare nulla. */
function count_request(): void
{
    try {
        @include_once __DIR__ . '/access.php';
        if (!Access::isExcluded()) {
            Counter::add(['contact' => 'form']);
        }
    } catch (Throwable) {
        // pazienza: si perde un numero, non la richiesta
    }
}

$lang  = field('lang', 2) === 'it' ? 'it' : 'en';
$pages = PAGES[$lang];

// ---------- Protezione dallo spam ----------
// 1. Campo trappola compilato: è un bot. Fingiamo che sia andato tutto bene.
// 2. Modulo inviato troppo in fretta dopo l'apertura della pagina: idem.
$ts = (int)field('ts', 20);
$tooFast = $ts > 0 && (time() - intdiv($ts, 1000)) < MIN_SECONDS;
if (field('website') !== '' || $tooFast) {
    header('Location: ' . $pages['thanks'], true, 303);
    exit;
}

// ---------- Lettura e controllo dei campi ----------
$data = [
    'name'       => one_line(field('name', 120)),
    'company'    => one_line(field('company', 120)),
    'email'      => one_line(field('email', 160)),
    'phone'      => one_line(field('phone', 40)),
    'event_type' => one_line(field('event_type', 80)),
    'date'       => one_line(field('date', 60)),
    'guests'     => one_line(field('guests', 6)),
    'message'    => field('message', 4000),
    'privacy'    => field('privacy', 3),
];
// La data arriva dal calendario come AAAA-MM-GG: nell'email la scriviamo GG/MM/AAAA
if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data['date'], $m)) {
    $data['date'] = "$m[3]/$m[2]/$m[1]";
}

$errors = [];
$msg = [
    'en' => ['name' => 'Please enter your name.', 'company' => 'Please enter your company or brand.',
             'email' => 'Please enter a valid email address.', 'privacy' => 'Please confirm that you have read the privacy notice.',
             'send' => 'The message could not be sent. Please write to ciao@toscanastory.com.'],
    'it' => ['name' => 'Inserite nome e cognome.', 'company' => 'Inserite l’azienda o il brand.',
             'email' => 'Inserite un indirizzo email valido.', 'privacy' => 'Confermate di aver letto l’informativa privacy.',
             'send' => 'Non è stato possibile inviare il messaggio. Scrivete a ciao@toscanastory.com.'],
][$lang];

if ($data['name'] === '')    { $errors[] = $msg['name']; }
if ($data['company'] === '') { $errors[] = $msg['company']; }
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = $msg['email']; }
if ($data['privacy'] !== 'yes') { $errors[] = $msg['privacy']; }
if ($data['guests'] !== '' && !ctype_digit($data['guests'])) { $data['guests'] = ''; }

// ---------- Invio ----------
if (!$errors) {
    $labels = ['name' => 'Nome', 'company' => 'Azienda', 'email' => 'Email', 'phone' => 'Telefono',
               'event_type' => 'Tipo di evento', 'date' => 'Data', 'guests' => 'Ospiti', 'message' => 'Messaggio'];
    $body = "Nuova richiesta dal sito toscanastory.com (" . strtoupper($lang) . ")\n\n";
    foreach ($labels as $key => $label) {
        $value = $data[$key] !== '' ? $data[$key] : '—';
        $body .= $key === 'message' ? "\n$label:\n$value\n" : "$label: $value\n";
    }
    $body .= "\nInformativa privacy letta: sì · " . date('d/m/Y H:i') . "\n";

    $subject = '=?UTF-8?B?' . base64_encode('Richiesta evento · ' . $data['company']) . '?=';
    $headers = implode("\r\n", [
        'From: Toscana Story <' . MAIL_FROM . '>',
        'Reply-To: ' . $data['email'],
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ]);

    // A capo del sistema in tutto il testo: su Windows la posta vuole \r\n, e alcuni server rifiutano il solo \n
    $body = preg_replace('~\r\n?|\n~', PHP_EOL, $body);
    // Su Windows il quinto parametro (-f) è ignorato: il mittente lo dà l'intestazione From
    if (mail(MAIL_TO, $subject, $body, $headers, '-f' . MAIL_FROM)) {
        count_request();
        header('Location: ' . $pages['thanks'], true, 303);
        exit;
    }
    $errors[] = $msg['send'];
}

// ---------- Errori: pagina semplice con l'elenco e il link per tornare ----------
http_response_code(422);
$title = $lang === 'it' ? 'Controlla il modulo' : 'Please check the form';
$back  = $lang === 'it' ? 'Torna al modulo' : 'Back to the form';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= htmlspecialchars($title) ?> · Toscana Story</title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <main class="page">
    <h1 class="display"><?= htmlspecialchars($title) ?></h1>
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?= htmlspecialchars($error) ?></li>
      <?php endforeach; ?>
    </ul>
    <p><a class="button" href="<?= $pages['back'] ?>"><?= $back ?></a></p>
  </main>
</body>
</html>

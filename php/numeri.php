<?php
/**
 * Toscana Story · pagina riservata con i numeri del sito.
 *
 * Mostra i totali raccolti da php/counter.php, un mese alla volta oppure gli ultimi dodici.
 * Si apre solo con il suo indirizzo completo, che finisce con una chiave segreta, e con la password: li gestisce php/access.php.
 * La chiave non va mai scritta nel codice, che è pubblico.
 */
declare(strict_types=1);
ini_set('display_errors', '0');

require_once __DIR__ . '/access.php';

const MONTHS = ['', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno',
    'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
const WEEKDAYS = ['domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato'];
const ARROW = '<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">'
    . '<path d="m2.5 5.25 5.5 5.5 5.5-5.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';

// Senza la chiave nell'indirizzo questa pagina non esiste: stessa risposta di un indirizzo inventato
if (!Access::hasUrlKey()) {
    http_response_code(404);
    readfile(__DIR__ . '/../404.html');
    exit;
}

// La pagina non va in memoria nel browser, non finisce su Google e non carica niente da altri siti
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; font-src 'self'; "
    . "form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

// ---------- Password: entrare, uscire, sceglierla ----------

$code  = is_string($_GET['link'] ?? null) ? $_GET['link'] : '';   // arriva con il link nella mail
$error = '';
$info  = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
        http_response_code(403);
        exit;
    }
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $done = false;
    switch ($_POST['action'] ?? '') {
        case 'enter':
            $done = Access::enter($password);
            $error = Access::isBlocked()
                ? 'Troppe password sbagliate: riprova fra un’ora, oppure fatti mandare il link qui sotto.'
                : 'La password non è giusta.';
            break;
        case 'choose':
            $done = Access::choose($code, $password);
            $error = mb_strlen($password) < Access::MIN_LENGTH
                ? 'La password è troppo corta: servono almeno ' . Access::MIN_LENGTH . ' caratteri.'
                : 'Non sono riuscito a salvare la password. Prova con un link nuovo.';
            break;
        case 'leave':
            Access::leave();
            $done = true;
            break;
        case 'link':
            [$info, $error] = match (Access::sendLink()) {
                'sent' => ['Il link è partito: guarda la posta di ' . Access::MAIL . ', anche lo spam. Vale un’ora.', ''],
                'wait' => ['', 'Il link è già partito da poco: guarda la posta, anche lo spam. Se non c’è, riprova più tardi.'],
                default => ['', 'Il link non è partito: il server non riesce a salvare o a mandare la mail.'],
            };
            break;
    }
    if ($done) {
        header('Location: ' . Access::url(), true, 303); // così ricaricando la pagina non si rimanda il modulo
        exit;
    }
}

if (!Access::isIn()) {
    page_password($code, $error, $info);
    exit;
}
page_numbers();

// ---------- Pagina 1: la password ----------

function page_password(string $code, string $error, string $info): void
{
    $choose = $code !== '' && Access::isLinkValid($code);
    if ($code !== '' && !$choose) {
        $error = 'Questo link è scaduto o è già stato usato: chiedine un altro qui sotto.';
    }
    page_top();
    ?>
  <main class="page" id="main">
    <a class="page__logo" href="../"><img src="../assets/logo/toscana-story-logo.svg" alt="Toscana Story" width="324" height="247"></a>
    <h1 class="display">numeri.</h1>
    <p><?= $choose ? 'Scegli la password per vedere le visite del sito. La userà chiunque debba guardare questa pagina.'
                   : 'Le visite del sito, solo per chi ha la password.' ?></p>
    <?php if ($info !== ''): ?><p class="numbers-status" role="status"><?= e($info) ?></p><?php endif ?>

    <form class="numbers-login" method="post" action="<?= e(Access::url($choose ? ['link' => $code] : [])) ?>">
      <!-- Nome utente nascosto: serve solo ai telefoni e ai browser per ricordare la password -->
      <input type="text" name="username" value="Numeri Toscana Story" autocomplete="username" hidden>
      <div class="form__rows">
        <div class="field">
          <label for="password"><?= $choose ? 'Password nuova' : 'Password' ?></label>
          <div class="field__body">
            <input id="password" name="password" type="password" required autofocus
              <?= $choose ? 'minlength="' . Access::MIN_LENGTH . '" autocomplete="new-password"' : 'autocomplete="current-password"' ?>
              <?= $error !== '' ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>>
            <?php if ($choose): ?><p class="hint">Almeno <?= Access::MIN_LENGTH ?> caratteri. Va bene anche una frase.</p><?php endif ?>
            <?php if ($error !== ''): ?><p class="field__error" id="password-error"><?= e($error) ?></p><?php endif ?>
          </div>
        </div>
      </div>
      <button class="button" name="action" value="<?= $choose ? 'choose' : 'enter' ?>"><?= $choose ? 'Salva ed entra' : 'Entra' ?></button>
    </form>

    <?php if (!$choose): ?>
    <h2>Prima volta, o password dimenticata?</h2>
    <p>Ti arriva una mail a <?= e(Access::MAIL) ?> con il link per sceglierla.</p>
    <form method="post" action="<?= e(Access::url()) ?>"><button class="link-button" name="action" value="link">Manda il link</button></form>
    <?php endif ?>
  </main>
    <?php
    page_bottom();
}

// ---------- Pagina 2: i numeri ----------

function page_numbers(): void
{
    $now   = Counter::now();
    $today = $now->format('Y-m-d');
    $first = Counter::firstDay() ?? $today;
    $year  = ($_GET['vista'] ?? '') === 'anno';
    $month = chosen_month($first, $now);
    $isNow = $month->format('Y-m') === $now->format('Y-m');

    // Totali e barre del periodo scelto
    if ($year) {
        $start = $now->modify('first day of -11 months')->format('Y-m-d');
        $from = max($first, $start);
        [$totals, $bars] = year_data($now, $first);
    } else {
        $from = max($first, $month->format('Y-m-d'));
        $totals = Counter::month($month->format('Y-m'));
        $bars = month_bars($month, $totals['days'] ?? [], $first, $today);
    }
    $to       = $year || $isNow ? $today : $month->format('Y-m-t');
    $visits   = array_sum($totals['days'] ?? []);
    $contacts = $totals['contact'] ?? [];
    $requests = $contacts['form'] ?? 0;
    unset($contacts['form']);
    $days     = (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days + 1;
    $title    = $year ? 'ultimi 12 mesi' : month_name($month);

    page_top();
    ?>
  <header class="site-header">
    <a class="site-header__logo" href="../"><img src="../assets/logo/toscana-story-logo.svg" alt="Toscana Story, vai al sito" width="324" height="247"></a>
    <form method="post" action="<?= e(Access::url()) ?>"><button class="link-button" name="action" value="leave">Esci</button></form>
  </header>

  <main class="section" id="main">
    <h1 class="section__label">numeri</h1>
    <div class="section__body">

      <?php if (!Counter::canWrite()): ?>
      <p class="numbers-status" role="alert">Attenzione: il server non riesce a scrivere nella cartella App_Data, quindi in questo momento le visite non vengono contate.</p>
      <?php endif ?>

      <!-- Periodo: un mese alla volta con le frecce, oppure gli ultimi dodici mesi -->
      <nav class="period" aria-label="Periodo">
        <h2 class="period__title"><?= e($title) ?></h2>
        <?php if (!$year): ?>
        <div class="period__arrows">
          <?= month_link($month->modify('-1 month'), $first, $now, 'prev') ?>
          <?= month_link($month->modify('+1 month'), $first, $now, 'next') ?>
        </div>
        <?php endif ?>
        <a class="period__switch" href="<?= e(Access::url($year ? [] : ['vista' => 'anno'])) ?>"><?= $year ? 'Mese per mese' : 'Ultimi 12 mesi' ?></a>
      </nav>

      <dl class="stats">
        <div class="stat"><dt><?= $visits === 1 ? 'visita' : 'visite' ?> <?= e(!$year ? in_month($month) : ($from > $start ? since($first) : 'in 12 mesi')) ?></dt><dd><?= number($visits) ?></dd></div>
        <?php if ($isNow && !$year): $n = $totals['days'][$today] ?? 0 ?>
        <div class="stat"><dt><?= $n === 1 ? 'visita' : 'visite' ?> oggi</dt><dd><?= number($n) ?></dd></div>
        <?php else: ?>
        <div class="stat"><dt>visite al giorno, in media</dt><dd><?= average($visits, $days) ?></dd></div>
        <?php endif ?>
        <div class="stat"><dt>tocchi su WhatsApp, telefono, mail e Instagram</dt><dd><?= number(array_sum($contacts)) ?></dd></div>
        <div class="stat"><dt><?= $requests === 1 ? 'richiesta inviata' : 'richieste inviate' ?> dal modulo</dt><dd><?= number($requests) ?></dd></div>
      </dl>
      <?php if (!$year && ($compare = compare($month, $first, $now)) !== ''): ?>
      <p class="numbers-compare"><?= e($compare) ?></p>
      <?php endif ?>

      <?php if ($visits === 0 && $first === $today): ?>
      <p class="numbers-status">Ancora nessuna visita. Per provare apri il sito da un altro telefono e poi ricarica questa pagina: le visite da questo dispositivo non si contano.</p>
      <?php endif ?>

      <?php chart($bars, $year) ?>

      <div class="groups">
        <?php
        group('Da quale Paese', $totals['country'] ?? [], ['unknown' => 'Non si sa'] + require __DIR__ . '/countries.php', 'Altri Paesi');
        group('Da dove arrivano', $totals['source'] ?? [], ['direct' => 'Diretto', 'other' => 'Altri siti'], 'Altri siti');
        ?>
        <div class="groups__stack">
          <?php
          group('Telefono o computer', $totals['device'] ?? [], ['phone' => 'Telefono', 'tablet' => 'Tablet', 'computer' => 'Computer']);
          group('In che lingua leggono', $totals['language'] ?? [], ['en' => 'Inglese', 'it' => 'Italiano', 'ko' => 'Coreano']);
          group('Quali contatti toccano', $contacts, ['whatsapp' => 'WhatsApp', 'phone' => 'Telefono', 'email' => 'Mail', 'instagram' => 'Instagram']);
          ?>
        </div>
      </div>

      <section class="numbers-notes">
        <h2 class="group__title">Come si leggono</h2>
        <ul>
          <li>Sono visite, non persone: ogni arrivo sul sito vale una visita. Chi cambia lingua o ricarica la pagina non conta due volte, chi torna più tardi sì.</li>
          <li>«Diretto» vuol dire che il browser non dice da dove arriva la persona: indirizzo scritto a mano, link su WhatsApp o in una mail, QR code.</li>
          <li>Il Paese è approssimativo: si ricava dal fuso orario del telefono o del computer.</li>
          <li>Si conta <?= e(since($first)) ?>.</li>
        </ul>
        <h2 class="group__title">Chi non si conta</h2>
        <ul>
          <li>Chi ha messo la password in questa pagina, da quel browser. Vale anche dopo «Esci»: per provare il contatore apri il sito in incognito.</li>
          <li>I titolari, dopo aver aperto una volta questo link in ogni browser che usano: <a href="non-contarmi.php">www.toscanastory.com/php/non-contarmi.php</a></li>
          <li>Chi ha chiesto al browser di non essere seguito: le visite vere sono un po’ di più.</li>
        </ul>
        <h2 class="group__title">Chi può aprire questa pagina</h2>
        <ul>
          <li>Chi ha il suo indirizzo completo, quello che vedi adesso nella barra del browser, e la password. Con un indirizzo diverso esce «pagina non trovata».</li>
          <li>Su ogni dispositivo la password si rimette una volta al mese.</li>
          <li>Per togliere l’accesso a qualcuno si cambia la password: premi «Esci», poi «Manda il link». Chi era entrato con quella vecchia esce subito.</li>
        </ul>
      </section>
    </div>
  </main>
    <?php
    page_bottom('<script type="module" src="../js/numeri.js?v=20261230a"></script>');
}

// ---------- Pezzi della pagina ----------

function page_top(): void
{
    ?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Numeri · Toscana Story</title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#F3F3F0">
  <link rel="icon" href="../favicon.ico?v=2" sizes="48x48">
  <link rel="icon" href="../assets/icons/favicon.svg?v=2" type="image/svg+xml">
  <link rel="apple-touch-icon" href="../apple-touch-icon.png?v=2">
  <link rel="stylesheet" href="../css/style.css?v=20261230a">
  <link rel="stylesheet" href="../css/numeri.css?v=20261231a">
</head>
<body>
    <?php
}

function page_bottom(string $script = ''): void
{
    ?>
  <?= $script ?>

</body>
</html>
    <?php
}

/** Freccia verso un altro mese: spenta se per quel mese non ci sono numeri. */
function month_link(DateTimeImmutable $month, string $first, DateTimeImmutable $now, string $rel): string
{
    $key = $month->format('Y-m');
    if ($key < substr($first, 0, 7) || $key > $now->format('Y-m')) {
        return '<span aria-hidden="true">' . ARROW . '</span>';
    }
    return '<a rel="' . $rel . '" href="' . e(Access::url(['mese' => $key])) . '" aria-label="' . e(month_name($month)) . '">' . ARROW . '</a>';
}

/**
 * Grafico a barre. $bars: elenco di ['axis' => scritta sotto, 'text' => frase, 'name' => riga della tabella, 'value' => numero o null].
 * È disegnato in percentuale, quindi si adatta da solo alla larghezza dello schermo.
 */
function chart(array $bars, bool $year): void
{
    $values = array_map(static fn (array $bar): int => $bar['value'] ?? 0, $bars);
    $max    = max($values);
    $step   = scale_step($max);
    $top    = max($step, (int)ceil($max / $step) * $step);
    $slot   = 100 / count($bars);
    $best   = $bars[array_search($max, $values, true)];
    $what   = $year ? 'mese per mese' : 'giorno per giorno';
    $pct    = static fn (float $value): string => rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.') . '%';
    ?>
      <figure class="chart<?= $year ? ' chart--year' : '' ?>" data-chart>
        <figcaption class="chart__head">
          <span class="chart__title">Visite <?= $what ?></span>
          <span class="chart__read" data-chart-read aria-live="polite"><?= $max > 0 ? e(($year ? 'Il mese migliore: ' : 'Il giorno migliore: ') . $best['text']) : 'Nessuna visita in questo periodo' ?></span>
        </figcaption>
        <div class="chart__plot">
          <svg class="chart__scale" width="<?= max(1, strlen(number($top))) * 0.6 ?>em" height="18em" aria-hidden="true" focusable="false">
            <svg y="0.6em" width="100%" height="15.4em" overflow="visible">
              <?php for ($v = 0; $v <= $top; $v += $step): ?><text x="100%" y="<?= $pct(100 - 100 * $v / $top) ?>" dy="0.35em" text-anchor="end"><?= number($v) ?></text><?php endfor ?>

            </svg>
          </svg>
          <svg class="chart__bars" width="100%" height="18em" data-chart-bars tabindex="0" role="img" aria-label="Grafico delle visite <?= $what ?>. Con le frecce si leggono una per una; gli stessi numeri sono nella tabella qui sotto.">
            <svg y="0.6em" width="100%" height="15.4em" overflow="visible">
              <?php for ($v = 0; $v <= $top; $v += $step): $y = $pct(100 - 100 * $v / $top) ?><line class="chart__line" x1="0" x2="100%" y1="<?= $y ?>" y2="<?= $y ?>"/><?php endfor ?>

              <?php foreach ($bars as $i => $bar): if ($bar['value'] !== null): $x = $pct($slot * ($i + 0.5)) ?>
              <g data-text="<?= e($bar['text']) ?>"><rect x="<?= $pct($slot * $i) ?>" width="<?= $pct($slot) ?>" height="100%"/><?php if ($bar['value'] > 0): ?><line class="chart__bar" x1="<?= $x ?>" x2="<?= $x ?>" y1="100%" y2="<?= $pct(100 - 100 * $bar['value'] / $top) ?>"/><?php endif ?></g>
              <?php endif; endforeach ?>
            </svg>
            <?php foreach ($bars as $i => $bar): if ($bar['axis'] !== ''): ?><text x="<?= $pct($slot * ($i + 0.5)) ?>" y="17.6em" text-anchor="middle"><?= e($bar['axis']) ?></text><?php endif; endforeach ?>

          </svg>
        </div>
        <details class="chart__table">
          <summary>Gli stessi numeri in tabella</summary>
          <table>
            <thead><tr><th scope="col"><?= $year ? 'Mese' : 'Giorno' ?></th><th scope="col">Visite</th></tr></thead>
            <tbody>
              <?php foreach (array_reverse($bars) as $bar): if ($bar['value'] !== null): ?><tr><th scope="row"><?= e($bar['name']) ?></th><td><?= number($bar['value']) ?></td></tr>
              <?php endif; endforeach ?>
            </tbody>
          </table>
        </details>
      </figure>
    <?php
}

/** Una classifica: nome, barra, numero. Le voci oltre la settima si sommano in $rest. */
function group(string $title, array $data, array $names, string $rest = ''): void
{
    $data = array_filter($data);
    arsort($data);
    // La voce che raccoglie "tutti gli altri" sta sempre in fondo
    $others = $data['other'] ?? 0;
    unset($data['other']);
    if ($rest !== '' && count($data) > 7) {
        $others += array_sum(array_slice($data, 7));
        $data = array_slice($data, 0, 7);
    }
    $rows = [];
    foreach ($data as $key => $value) {
        $rows[] = [$names[$key] ?? (string)$key, $value];
    }
    if ($others > 0) {
        $rows[] = [$rest, $others];
    }
    $max = max([1, ...array_column($rows, 1)]);
    ?>
        <section class="group">
          <h2 class="group__title"><?= e($title) ?></h2>
          <?php if (!$rows): ?><p class="group__empty">Ancora niente.</p><?php else: ?>
          <dl class="meters">
            <?php foreach ($rows as [$name, $value]): ?><div class="meter"><dt><?= e($name) ?></dt><dd><svg width="100%" height="6" aria-hidden="true" focusable="false"><rect width="<?= round(100 * $value / $max, 1) ?>%" height="6"/></svg><span><?= number($value) ?></span></dd></div>
            <?php endforeach ?>
          </dl>
          <?php endif ?>
        </section>
    <?php
}

// ---------- Conti ----------

/** Mese scelto nell'indirizzo (?mese=AAAA-MM), se per quel mese ci sono numeri; altrimenti quello in corso. */
function chosen_month(string $first, DateTimeImmutable $now): DateTimeImmutable
{
    $key = $_GET['mese'] ?? '';
    if (!is_string($key) || preg_match('~^\d{4}-(0[1-9]|1[0-2])$~', $key) !== 1
        || $key < substr($first, 0, 7) || $key > $now->format('Y-m')) {
        $key = $now->format('Y-m');
    }
    return new DateTimeImmutable($key . '-01');
}

/** Barre di un mese, una per giorno. I giorni prima dell'inizio del conteggio e quelli futuri restano vuoti (null). */
function month_bars(DateTimeImmutable $month, array $days, string $first, string $today): array
{
    $bars = [];
    for ($n = 1; $n <= (int)$month->format('t'); $n++) {
        $day   = $month->setDate((int)$month->format('Y'), (int)$month->format('n'), $n);
        $key   = $day->format('Y-m-d');
        $value = $key < $first || $key > $today ? null : ($days[$key] ?? 0);
        $bars[] = [
            'axis'  => $n % 7 === 1 ? (string)$n : '',
            'name'  => day_name($day),
            'text'  => day_name($day) . ', ' . visits((int)$value),
            'value' => $value,
        ];
    }
    return $bars;
}

/**
 * Totali e barre degli ultimi dodici mesi, compreso quello in corso.
 * Nel primo anno si parte dal primo mese contato: il grafico si riempie da sinistra, i mesi che devono venire restano vuoti (null).
 */
function year_data(DateTimeImmutable $now, string $first): array
{
    $totals = [];
    $bars = [];
    $start = new DateTimeImmutable(max(substr($first, 0, 7), $now->modify('first day of -11 months')->format('Y-m')) . '-01');
    for ($i = 0; $i < 12; $i++) {
        $month = $start->modify("+$i months");
        $data  = Counter::month($month->format('Y-m'));
        foreach ($data as $group => $entries) {
            foreach ($entries as $name => $value) {
                $totals[$group][$name] = ($totals[$group][$name] ?? 0) + $value;
            }
        }
        $value = $month->format('Y-m') > $now->format('Y-m') ? null : array_sum($data['days'] ?? []);
        $bars[] = [
            'axis'  => substr(MONTHS[(int)$month->format('n')], 0, 3),
            'name'  => month_name($month),
            'text'  => month_name($month) . ', ' . visits((int)$value),
            'value' => $value,
        ];
    }
    return [$totals, $bars];
}

/** Confronto con il mese prima. Per il mese in corso si confrontano gli stessi giorni, altrimenti non sarebbe giusto. */
function compare(DateTimeImmutable $month, string $first, DateTimeImmutable $now): string
{
    $before = $month->modify('-1 month');
    if ($before->format('Y-m-d') < $first) {
        return ''; // il mese prima non è stato contato tutto
    }
    $days = Counter::month($before->format('Y-m'))['days'] ?? [];
    if ($month->format('Y-m') !== $now->format('Y-m')) {
        return ucfirst(in_month($before)) . ' le visite erano ' . number(array_sum($days)) . '.';
    }
    $last = $before->format('Y-m-') . $now->format('d');
    $same = array_sum(array_filter($days, static fn (string $day): bool => $day <= $last, ARRAY_FILTER_USE_KEY));
    return ucfirst(in_month($before)) . ', negli stessi giorni, le visite erano ' . number($same) . '.';
}

/** Distanza fra le righe del grafico: un numero tondo, per avere al massimo quattro righe. */
function scale_step(int $max): int
{
    for ($unit = 1; ; $unit *= 10) {
        foreach ([1, 2, 5] as $n) {
            if ($max <= 4 * $n * $unit) {
                return $n * $unit;
            }
        }
    }
}

// ---------- Parole ----------

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES);
}

function number(int $value): string
{
    return number_format($value, 0, ',', '.');
}

/** Media con un decimale, senza ",0" in fondo. */
function average(int $total, int $days): string
{
    return preg_replace('~,0$~', '', number_format($total / max(1, $days), 1, ',', '.'));
}

function visits(int $value): string
{
    return number($value) . ($value === 1 ? ' visita' : ' visite');
}

/** "dicembre 2026" */
function month_name(DateTimeImmutable $day): string
{
    return MONTHS[(int)$day->format('n')] . ' ' . $day->format('Y');
}

/** "a dicembre", "ad aprile" */
function in_month(DateTimeImmutable $day): string
{
    $name = MONTHS[(int)$day->format('n')];
    return ($name[0] === 'a' ? 'ad ' : 'a ') . $name;
}

/** "30 dicembre", "1º gennaio" */
function date_name(DateTimeImmutable $day): string
{
    return $day->format('j') . ($day->format('j') === '1' ? 'º ' : ' ') . MONTHS[(int)$day->format('n')];
}

/** "mercoledì 30 dicembre" */
function day_name(DateTimeImmutable $day): string
{
    return WEEKDAYS[(int)$day->format('w')] . ' ' . date_name($day);
}

/** "dal 30 dicembre 2026", "dall’8 gennaio 2027" */
function since(string $first): string
{
    $day = new DateTimeImmutable($first);
    return (in_array($day->format('j'), ['8', '11'], true) ? 'dall’' : 'dal ') . date_name($day) . ' ' . $day->format('Y');
}

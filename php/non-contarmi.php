<?php
/**
 * Toscana Story · "non contarmi": le visite del browser che apre questa pagina non entrano più nei numeri del sito.
 *
 * È per i titolari e per chi lavora al sito: si apre una volta in ogni browser che si usa, sul telefono e sul computer.
 * Non mostra i numeri e non chiede password. L'indirizzo non è segreto: chi lo apre toglie dal conteggio solo se stesso.
 */
declare(strict_types=1);
ini_set('display_errors', '0');

require_once __DIR__ . '/access.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$done = Access::isExcluded();
Access::exclude();

// La prima volta il cookie si mette e la pagina si ricarica, per vedere se torna indietro:
// un browser che blocca i cookie non può ricordarselo, e non va detto "fatto" a vuoto.
$justTried = (int)($_GET['prova'] ?? 0) > time() - 60;
if (!$done && !$justTried) {
    header('Location: non-contarmi.php?prova=' . time(), true, 303);
    exit;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Non contarmi · Toscana Story</title>
  <!-- Si legge nell'anteprima del link, per esempio su WhatsApp -->
  <meta name="description" content="Da aprire una volta sul telefono e una sul computer: le tue visite al sito non si contano più.">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#F3F3F0">
  <link rel="icon" href="../favicon.ico?v=2" sizes="48x48">
  <link rel="icon" href="../assets/icons/favicon.svg?v=2" type="image/svg+xml">
  <link rel="apple-touch-icon" href="../apple-touch-icon.png?v=2">
  <link rel="stylesheet" href="../css/style.css?v=20261230a">
</head>
<body>
  <main class="page" id="main">
    <a class="page__logo" href="../it/"><img src="../assets/logo/toscana-story-logo.svg" alt="Toscana Story, vai al sito" width="324" height="247"></a>
    <?php if ($done): ?>
    <h1 class="display">fatto.</h1>
    <p class="subhead">Da questo browser le tue visite al sito non entrano più nelle statistiche.</p>
    <p>Vale solo qui: apri lo stesso link anche sugli altri telefoni e computer che usi, e in ogni altro browser, per esempio Safari o Chrome.</p>
    <p>Per ricordarselo il sito ha salvato un <a href="../it/privacy/#cookies">cookie tecnico</a>, uguale per tutti, che dice solo di non contare. Se un giorno cancelli i cookie, riapri questo link.</p>
    <p><a class="button" href="../it/">Vai al sito</a></p>
    <?php else: ?>
    <h1 class="display">non ancora.</h1>
    <p class="subhead">Questo browser blocca i cookie, quindi non può ricordarsi di non contarti.</p>
    <p>Permetti i cookie di toscanastory.com nelle impostazioni del browser, poi riprova.</p>
    <p><a class="button" href="non-contarmi.php">Riprova</a></p>
    <?php endif ?>
  </main>
</body>
</html>

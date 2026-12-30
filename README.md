# Toscana Story · sito Brand Events

Sito di www.toscanastory.com in HTML, CSS e JavaScript puri, più un file PHP per il modulo contatti.
Inglese in `/`, italiano in `/it/`.

## Cartelle

| Cartella | Contenuto |
| --- | --- |
| `index.html`, `it/` | Pagine principali (EN, IT) |
| `privacy/`, `it/privacy/` | Informativa privacy e cookie |
| `thanks/`, `it/grazie/` | Conferma dopo l'invio del modulo |
| `css/style.css` | Tutto lo stile; i colori sono variabili in cima al file |
| `js/` | Menu, selettore lingua, foto a schermo intero, modulo (controllo dei campi, tendina e calendario) |
| `php/send.php` | Riceve il modulo e invia l'email a ciao@toscanastory.com |
| `assets/` | Logo, font, icone, foto per il web |
| `foto-originali/` | Foto originali (non vanno online) |
| `tools/` | Script per ottimizzare le foto (non va online) |

## Come si pubblica

Ogni modifica salvata sul ramo `main` va online da sola in circa un minuto
(workflow `.github/workflows/pubblica.yml`). Si può anche lanciare a mano da
**Actions → Pubblica su Aruba → Run workflow**.

I dati FTP di Aruba si inseriscono una sola volta in
**Settings → Secrets and variables → Actions**: `FTP_HOST` (ftp.toscanastory.com), `FTP_USER`, `FTP_PASSWORD`, `FTP_DIR` (`/`).
Non vanno mai scritti nei file né in chat.

## Dove sta il sito

Il sito va nella **radice del dominio** (www.toscanastory.com), non più in `/public/`.
L'hosting è **Aruba Hosting Windows** (IIS, PHP 8.2): la configurazione del server è in `web.config`, che porta chi apre i vecchi indirizzi `/public/...` alla nuova home. Il file `.htaccess` resta solo come riferimento per un eventuale hosting Linux e non viene caricato.
Dopo la prima pubblicazione la vecchia cartella `public/` va rinominata (es. `public_backup_2026-12`), non cancellata.

## Come si cambia una foto

1. Metti la foto nuova in `foto-originali/`, con lo stesso nome della vecchia (es. `style-picnic.jpg`).
2. Cancella in `assets/img/` le versioni vecchie di quella foto (`style-picnic-*`).
3. Salva: alla pubblicazione le versioni per il web vengono rifatte in automatico.

Una foto con un nome nuovo va anche aggiunta nell'HTML: chiedilo a Claude.

## Come si cambia un testo

Cerca la frase in `index.html` (inglese) o `it/index.html` (italiano) e modificala.
Ricordati di cambiare la stessa frase anche nell'altra lingua.

## Come si cambia il modulo

Il modulo è in fondo a `index.html` (inglese) e `it/index.html` (italiano):

- le voci di "Tipo di evento" sono le `<option>` del `<select>`, divise nei due gruppi dell'indice (`<optgroup>`);
- i messaggi di errore sotto i campi sono negli attributi `data-error` (gli stessi testi sono anche in `php/send.php`);
- la tendina e il calendario con lo stile del sito li disegna `js/pickers.js` partendo da quei campi, solo su computer:
  su telefono e tablet si aprono quelli del dispositivo.

## Privacy e cookie

I testi sono in `privacy/index.html` (inglese) e `it/privacy/index.html` (italiano) e dicono la stessa cosa:
a ogni modifica si aggiornano tutti e due, con la data in cima. Il nome del titolare è anche in fondo a tutte le pagine.

Il banner dei cookie non c'è perché il sito non usa cookie e non contatta servizi esterni, e l'informativa lo dice.
Quindi **prima** di aggiungere qualcosa che arriva da un altro sito (statistiche, mappe, video, pixel, font, chat):

1. si aggiornano le due informative (cosa si aggiunge, chi riceve i dati, per quanto tempo);
2. se quel servizio usa cookie non tecnici, ci vuole il banner con il consenso, e il servizio parte solo dopo il sì.

Nel modulo la casella dice solo "ho letto l'informativa": per rispondere a una richiesta il consenso non serve.
Per mandare newsletter o pubblicità invece servirebbe un consenso a parte, facoltativo.

## Come si cambia la descrizione su Google

È la riga `<meta name="description">` in cima a `index.html` (inglese) e `it/index.html` (italiano).
La stessa frase va in `og:description`, che si vede quando si manda il link su WhatsApp.

- Inizia con "Toscana Story" e resta entro 150 caratteri: così Google la usa, intera, quando si cerca il nome.
- Una frase della pagina che non deve finire nella descrizione va chiusa in `<span data-nosnippet>…</span>`
  (oggi la presentazione in "our story" / "la nostra storia"). Sul sito si vede come prima.
- Google aggiorna i risultati quando ripassa dal sito: da qualche giorno a qualche settimana.

## Dopo una modifica a CSS o JS

Il server non dice ai browser per quanto tenere i file, quindi Safari sui telefoni
può continuare a usare quelli vecchi. Per questo i link a `css/style.css` e
`js/main.js` (in tutte le pagine HTML) e gli `import` in `js/main.js` hanno in fondo
`?v=...`: a ogni modifica di CSS o JS va cambiato quel valore ovunque (es. la data).

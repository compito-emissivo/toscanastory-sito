# Toscana Story · sito Brand Events

Sito di www.toscanastory.com in HTML, CSS e JavaScript puri, più pochi file PHP per il modulo contatti e per contare le visite.
Inglese in `/`, italiano in `/it/`.

## Cartelle

| Cartella | Contenuto |
| --- | --- |
| `index.html`, `it/` | Pagine principali (EN, IT) |
| `privacy/`, `it/privacy/` | Informativa privacy e cookie |
| `thanks/`, `it/grazie/` | Conferma dopo l'invio del modulo |
| `css/style.css` | Tutto lo stile; i colori sono variabili in cima al file (`css/numeri.css` è solo per la pagina riservata) |
| `js/` | Menu, selettore lingua, foto a schermo intero, modulo (controllo dei campi, tendina e calendario), contatore delle visite |
| `php/send.php` | Riceve il modulo e invia l'email a ciao@toscanastory.com |
| `php/` (gli altri file) | Contatore delle visite e pagina riservata |
| `assets/` | Logo, font, icone, foto per il web |
| `foto-originali/` | Foto originali (non vanno online) |
| `tools/` | Script per ottimizzare le foto, caricare i file e preparare la configurazione del server (non vanno online) |

## Come si pubblica

Ogni modifica salvata sul ramo `main` va online da sola in circa un minuto
(workflow `.github/workflows/pubblica.yml`). Si può anche lanciare a mano da
**Actions → Pubblica su Aruba → Run workflow**.

Si caricano solo i file nuovi o cambiati, così le altre pagine restano sempre aperte mentre si pubblica.
Lo fa `tools/pubblica_file.sh`: confronta ogni file con quello che sta su Aruba, carica quelli diversi e poi controlla
che siano arrivati giusti. Due conseguenze:

- un file cambiato a mano sul server torna uguale a quello di GitHub alla prima pubblicazione: le modifiche si fanno sempre qui;
- un file tolto da GitHub resta sul server: per toglierlo ci vuole una riga in `pubblica.yml` (c'è già un esempio).

I dati FTP di Aruba si inseriscono una sola volta in
**Settings → Secrets and variables → Actions**: `FTP_HOST` (ftp.toscanastory.com), `FTP_USER`, `FTP_PASSWORD`, `FTP_DIR` (`/`).
Non vanno mai scritti nei file né in chat.

## Dove sta il sito

Il sito va nella **radice del dominio** (www.toscanastory.com), non più in `/public/`.
L'hosting è **Aruba Hosting Windows** (IIS, PHP 8.2).
Dopo la prima pubblicazione la vecchia cartella `public/` va rinominata (es. `public_backup_2026-12`), non cancellata.

## Configurazione del server

La configurazione è il file `web.config` che sta su Aruba. Non si modifica a mano: la prepara `tools/prepara_webconfig.py`
partendo dall'originale di Aruba (`web.config.vecchio-sito`, sul server). Fa tre cose:

- porta chi apre i vecchi indirizzi `/public/...` alla nuova home;
- fa riconoscere al server le foto `.webp` e i font `.woff2`;
- per gli indirizzi che non esistono mostra `404.html` e risponde con il codice 404, così Google li toglie dai risultati.

Un `web.config` sbagliato blocca tutto il sito. Per questo `tools/pubblica_webconfig.sh` lo carica solo quando cambia,
poi apre alcune pagine: se una non risponde come deve, rimette da solo quello di prima e la pubblicazione risulta fallita.
Il file precedente resta sul server come `web.config.precedente`: per tornare indietro a mano, in FileZilla si toglie
`web.config` e si rinomina quello.

I file `web.config` e `.htaccess` di questo repository sono solo un riferimento e non vengono caricati.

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

Il banner dei cookie non c'è perché chi visita il sito non riceve cookie e non viene contattato nessun servizio esterno, e l'informativa lo dice.
Anche le visite le conta il sito da solo (vedi "Numeri del sito"): i due cookie che ci sono, tecnici, li riceve solo chi gestisce il sito.
Quindi **prima** di aggiungere qualcosa che arriva da un altro sito (altre statistiche, mappe, video, pixel, font, chat):

1. si aggiornano le due informative (cosa si aggiunge, chi riceve i dati, per quanto tempo);
2. se quel servizio usa cookie non tecnici, ci vuole il banner con il consenso, e il servizio parte solo dopo il sì.

Nel modulo la casella dice solo "ho letto l'informativa": per rispondere a una richiesta il consenso non serve.
Per mandare newsletter o pubblicità invece servirebbe un consenso a parte, facoltativo.

## Numeri del sito

Le visite si leggono in una pagina riservata, `php/numeri.php`. Per vederla servono due cose:

1. **l'indirizzo completo**, che finisce con una chiave impossibile da indovinare (`?chiave=…`): senza, esce "pagina non trovata".
   Questo repository è pubblico, quindi l'indirizzo completo non va mai scritto qui. Si ritrova nella mail con il link per la password;
2. **la password**, una sola per tutti, che ogni dispositivo chiede una volta al mese.
   Quando la si cambia, chi era entrato con quella vecchia esce.

La prima volta, o se ci si dimentica la password, "Manda il link" spedisce a ciao@toscanastory.com il link per sceglierla.

- **Cambiare l'indirizzo.** Quello vecchio smette subito di funzionare. La chiave nuova deve essere a caso, come quella che dà
  `openssl rand -hex 16`, e in `php/access.php` (`URL_KEY_HASH`) va solo la sua impronta: `printf %s 'CHIAVE' | openssl dgst -sha256`.
- **Non contare i titolari e chi lavora al sito.** Basta aprire una volta **www.toscanastory.com/php/non-contarmi.php** in ogni browser
  che si usa, sul telefono e sul computer: non mostra i numeri e non chiede password. Nei browser dove è già stata messa
  la password non serve. Il browser se lo ricorda con un cookie di 400 giorni, che riparte a ogni visita:
  in incognito, o cancellando i cookie, si torna a contare.
- **Come conta.** `js/visite.js`, presente in ogni pagina, avvisa `php/visite.php`, che aggiunge 1 ai totali in `php/counter.php`.
  Cosa vale come visita, quali robot si scartano e quali siti si riconoscono è scritto nei commenti di quei file.
- **Dove sono i dati.** Sul server, nella cartella `App_Data` (dal browser non si apre): un file al mese, `visite-AAAA-MM.json`.
  Chi pubblica il sito non li tocca e su GitHub non ci sono: per averne una copia si scaricano via FTP.
  In `visite-accesso.json` c'è l'impronta della password: se si cancella, basta sceglierne una nuova.
- **Solo totali.** Non si aggiungono mai indirizzi IP, orari, nomi o codici: è quello che permette di non avere il banner.
  Per contare qualcosa in più si aggiornano prima le due informative.
- **Se il sito cresce.** Una pagina nuova ha bisogno della riga `<script type="module" src="…/js/visite.js?v=…">`.
  Un contatto nuovo si aggiunge in `js/visite.js`, `php/visite.php` e `php/numeri.php`, una lingua in `php/visite.php` e `php/numeri.php` (il coreano c'è già).

## Come si cambia la descrizione su Google

È la riga `<meta name="description">` in cima a `index.html` (inglese) e `it/index.html` (italiano).
La stessa frase va in `og:description`, che si vede quando si manda il link su WhatsApp.

- Inizia con "Toscana Story" e resta entro 150 caratteri: così Google la usa, intera, quando si cerca il nome.
- Una frase della pagina che non deve finire nella descrizione va chiusa in `<span data-nosnippet>…</span>`
  (oggi la presentazione in "our story" / "la nostra storia"). Sul sito si vede come prima.
- Google aggiorna i risultati quando ripassa dal sito: da qualche giorno a qualche settimana.

## Dopo una modifica a CSS o JS

Il server non dice ai browser per quanto tenere i file, quindi Safari sui telefoni
può continuare a usare quelli vecchi. Per questo i link ai file CSS e JS (in tutte le pagine HTML
e in `php/numeri.php`) e gli `import` in `js/main.js` hanno in fondo
`?v=...`: a ogni modifica di CSS o JS va cambiato quel valore ovunque (es. la data).

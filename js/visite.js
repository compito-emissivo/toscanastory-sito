/* Contatore delle visite: dice al server (php/visite.php) che c'è stata una visita, il tocco su un contatto
   o un cambio di lingua. I totali si leggono in una pagina riservata (README, "Numeri del sito").

   Non usa cookie, non scrive niente nel telefono o nel computer di chi visita e non manda nulla che lo riconosca.
   Se cambia quello che si manda, va aggiornata l'informativa privacy (tutte e due le lingue).

   È staccato da main.js apposta: se un blocco pubblicità lo ferma, il resto del sito funziona lo stesso. */

const COUNTER = new URL('../php/visite.php', import.meta.url);

// Contatti da contare: nome nel contatore e come si riconosce il link
const CONTACTS = {
  whatsapp: 'a[href*="//wa.me/"]',
  phone: 'a[href^="tel:"]',
  email: 'a[href^="mailto:"]',
  instagram: 'a[href*="instagram.com/"]',
};
const counted = new Set(); // contatti già contati in questa apertura della pagina

// Solo sul sito vero: anteprime e copie di lavoro non contano
const onSite = /(^|\.)toscanastory\.com$/.test(window.location.hostname);
// Chi ha chiesto al browser di non essere seguito: Global Privacy Control, Do Not Track
const optedOut = navigator.globalPrivacyControl || navigator.doNotTrack === '1';

if (onSite && !optedOut && !navigator.webdriver && navigator.sendBeacon) {
  countVisit();
  document.addEventListener('click', countClick);
}

/** Manda i dati anche se la persona sta già lasciando la pagina. */
function send(data) {
  navigator.sendBeacon(COUNTER, new URLSearchParams(data));
}

/**
 * Una visita è un arrivo da fuori. Non lo sono il passaggio da una pagina all'altra del sito,
 * né la pagina ricaricata o riaperta con il tasto indietro.
 */
function countVisit() {
  const from = hostOf(document.referrer);
  const [navigation] = performance.getEntriesByType('navigation');
  if (from === hostOf(window.location.href) || ['reload', 'back_forward'].includes(navigation?.type)) return;

  // Una scheda aperta sullo sfondo conta solo quando la si guarda
  whenVisible(() => send({
    language: document.documentElement.lang,
    device: device(),
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || '', // da qui il server ricava il Paese
    from,
  }));
}

/** Tocco su un contatto (una volta sola per ogni apertura della pagina) o sul cambio di lingua. */
function countClick(event) {
  const link = event.target.closest('a[href]');
  if (!link) return;

  const contact = Object.keys(CONTACTS).find((name) => link.matches(CONTACTS[name]));
  if (contact && !counted.has(contact)) {
    counted.add(contact);
    send({ contact });
  }
  // Chi cambia lingua sposta la sua visita sull'altra: così si sa in che lingua si legge davvero il sito
  if (link.hreflang) send({ language: link.hreflang, before: document.documentElement.lang });
}

function whenVisible(action) {
  if (document.visibilityState === 'visible') { action(); return; }
  document.addEventListener('visibilitychange', () => action(), { once: true });
}

/** Nome del sito in un indirizzo, senza "www." ('' se non c'è o non si capisce). */
function hostOf(address) {
  try { return new URL(address).hostname.replace(/^www\./, ''); } catch { return ''; }
}

/** Telefono, tablet o computer. L'iPad si presenta come un Mac, ma con lo schermo tattile. */
function device() {
  const { userAgent, maxTouchPoints } = navigator;
  if (/iPad/.test(userAgent) || (/Macintosh/.test(userAgent) && maxTouchPoints > 1)) return 'tablet';
  if (/iPhone|iPod/.test(userAgent)) return 'phone';
  if (/Android/.test(userAgent)) return /Mobile/.test(userAgent) ? 'phone' : 'tablet';
  return 'computer';
}

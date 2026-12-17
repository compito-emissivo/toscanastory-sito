/* Modulo contatti: piccoli aiuti prima dell'invio. Il controllo vero lo fa php/send.php. */

export function initForm() {
  const form = document.querySelector('[data-form]');
  if (!form) return;

  // Ora di apertura della pagina: il server scarta gli invii troppo rapidi (tipici dei bot)
  const ts = form.querySelector('[data-form-ts]');
  if (ts) ts.value = String(Date.now());

  // Calendario della data: niente giorni già passati
  const date = form.querySelector('input[type="date"]');
  if (date) {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    date.min = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  }

  const status = form.querySelector('[data-form-status]');
  const button = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', (event) => {
    // Anteprima su claude.ai: non c'è un server PHP, quindi niente invio
    if (/(claude\.ai|claudeusercontent\.com)$/.test(window.location.hostname)) {
      event.preventDefault();
      if (status) status.hidden = false;
      return;
    }
    // Evita il doppio invio
    if (button) button.disabled = true;
  });
}

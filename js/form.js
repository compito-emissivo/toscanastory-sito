/* Modulo contatti: controllo dei campi prima dell'invio. Il controllo vero lo rifà php/send.php. */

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

  /* ---- Errori scritti sotto il campo, al posto dei fumetti del browser ----
     Le regole restano quelle dell'HTML (required, type="email", min, max...);
     il messaggio è nell'attributo data-error di ogni campo. */
  form.noValidate = true;
  const inputs = [...form.querySelectorAll('[data-error]')];

  const showError = (input, message) => {
    const id = `${input.id}-error`;
    let error = document.getElementById(id);
    if (!error && message) {
      error = document.createElement('p');
      error.id = id;
      error.className = 'field__error';
      input.closest('.field__body, .check').append(error);
    }
    if (error) error.textContent = message;
    if (message) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
    // Il lettore di schermo legge l'errore insieme al campo, dopo l'eventuale suggerimento
    const ids = (input.getAttribute('aria-describedby') || '').split(' ').filter((x) => x && x !== id);
    if (message) ids.push(id);
    if (ids.length) input.setAttribute('aria-describedby', ids.join(' '));
    else input.removeAttribute('aria-describedby');
  };

  const isValid = (input) => {
    const ok = input.checkValidity();
    showError(input, ok ? '' : input.dataset.error);
    return ok;
  };

  // Un errore già mostrato sparisce appena il campo è a posto
  inputs.forEach((input) => {
    ['input', 'change'].forEach((type) => {
      input.addEventListener(type, () => { if (input.hasAttribute('aria-invalid')) isValid(input); });
    });
  });

  const status = form.querySelector('[data-form-status]');
  const button = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', (event) => {
    const wrong = inputs.filter((input) => !isValid(input));
    if (wrong.length) {
      event.preventDefault();
      // Si va al primo campo da correggere (o alla sua faccia, se il campo vero è nascosto: js/pickers.js)
      const face = wrong[0].closest('.picker')?.querySelector('.picker__face:not([aria-hidden])');
      (face || wrong[0]).focus();
      return;
    }
    // Anteprima su claude.ai: non c'è un server PHP, quindi niente invio
    if (/(claude\.ai|claudeusercontent\.com)$/.test(window.location.hostname)) {
      event.preventDefault();
      if (status) status.hidden = false;
      return;
    }
    // Evita il doppio invio
    if (button) button.disabled = true;
  });

  // Tornando indietro dalla pagina di conferma il pulsante deve funzionare di nuovo
  window.addEventListener('pageshow', () => { if (button) button.disabled = false; });
}

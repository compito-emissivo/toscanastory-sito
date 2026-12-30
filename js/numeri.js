/* Pagina dei numeri: passando il mouse, il dito o le frecce sul grafico si legge la visita di ogni giorno (o mese).
   Senza JavaScript la pagina funziona lo stesso: gli stessi numeri sono nella tabella sotto il grafico. */

const chart = document.querySelector('[data-chart]');
if (chart) initChart(chart);

function initChart(figure) {
  const bars = figure.querySelector('[data-chart-bars]');
  const read = figure.querySelector('[data-chart-read]');
  const items = [...bars.querySelectorAll('[data-text]')];
  const start = read.textContent; // la frase iniziale: il giorno migliore
  let active = null;

  const show = (item) => {
    if (item === active) return;
    active?.classList.remove('is-active');
    active = item;
    active?.classList.add('is-active');
    read.textContent = active ? active.dataset.text : start;
  };

  // Barra sotto il puntatore: vale tutta la sua colonna, così è facile da prendere anche col dito
  const point = (event) => {
    const item = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-text]');
    if (item) show(item);
  };
  bars.addEventListener('pointerdown', point);
  bars.addEventListener('pointermove', point);
  bars.addEventListener('pointerleave', (event) => { if (event.pointerType === 'mouse') show(null); });
  bars.addEventListener('mousedown', (event) => event.preventDefault()); // dito e mouse non mettono la cornice: serve solo con la tastiera

  // Tastiera: frecce, inizio e fine
  bars.addEventListener('keydown', (event) => {
    const now = items.indexOf(active);
    const next = {
      ArrowRight: now + 1,
      ArrowLeft: now < 0 ? items.length - 1 : now - 1,
      Home: 0,
      End: items.length - 1,
    }[event.key];
    if (next === undefined) return;
    event.preventDefault();
    show(items[Math.min(items.length - 1, Math.max(0, next))]);
  });
  bars.addEventListener('blur', () => show(null));
}

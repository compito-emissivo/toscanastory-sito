/* Stili di evento su telefono: una scheda per volta, con pallini sotto la fila.
   - I pallini indicano la scheda visibile e, toccati, portano a quella scheda.
   - Un link dell'indice (es. #style-picnic) porta la pagina alla sezione e la
     fila direttamente sulla scheda scelta, centrata (anche su Safari).
   Su tablet e desktop le schede sono tutte visibili: i pallini sono nascosti
   dal CSS e i link funzionano come normali ancore. */

export function initStyles() {
  const list = document.querySelector('[data-styles-list]');
  if (!list) return;
  const cards = [...list.querySelectorAll('.style-card')];
  if (!cards.length) return;

  // Stessa soglia del CSS: sotto i 40em la fila scorre in orizzontale
  const phone = window.matchMedia('(max-width: 39.99em)');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  // Posizione orizzontale di una scheda dentro la fila
  const leftOf = (i) => cards[i].offsetLeft - cards[0].offsetLeft;
  // Scheda visibile ora (ogni scheda è larga quanto la fila)
  const currentIndex = () => Math.round(list.scrollLeft / (list.clientWidth || 1));

  /* ---- Pallini: uno per scheda, etichetta = titolo della scheda ---- */
  const dots = document.createElement('div');
  dots.className = 'styles__dots';
  dots.setAttribute('role', 'group');
  dots.setAttribute('aria-label', list.dataset.dotsLabel || 'Choose an event style');

  const buttons = cards.map((card, i) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'styles__dot';
    const title = card.querySelector('.style-card__title');
    button.setAttribute('aria-label', title ? title.textContent.trim() : String(i + 1));
    button.addEventListener('click', () => goTo(i, true));
    dots.append(button);
    return button;
  });
  list.after(dots);

  // Il pallino della scheda visibile diventa rosso
  let active = -1;
  const markActive = (i) => {
    if (i === active) return;
    active = i;
    buttons.forEach((b, n) => b.setAttribute('aria-current', String(n === i)));
  };

  // Porta la fila sulla scheda i (animata se richiesto e consentito).
  // Senza animazione si imposta scrollLeft direttamente: è il modo che funziona
  // su tutti i browser (Safari sui telefoni non accetta behavior: "instant").
  function goTo(i, animate) {
    if (animate && !reduceMotion.matches) {
      list.scrollTo({ left: leftOf(i), behavior: 'smooth' });
    } else {
      list.scrollLeft = leftOf(i);
    }
    markActive(i);
  }

  // Durante lo scorrimento col dito aggiorna il pallino (al massimo una volta per frame)
  let ticking = false;
  list.addEventListener('scroll', () => {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
      markActive(currentIndex());
      ticking = false;
    });
  }, { passive: true });

  /* ---- Link dell'indice verso una scheda ---- */
  const indexOfHash = (hash) => cards.findIndex((card) => '#' + card.id === hash);

  // Prima si sistema la fila (senza animazione), poi si porta la pagina alla scheda:
  // così il browser non deve scorrere in due direzioni insieme, che è ciò che
  // prima lasciava in vista la scheda vicina.
  // La posizione verticale si calcola a mano (niente scrollIntoView, che su
  // Safari può muovere anche la fila) tenendo conto della barra in alto.
  function showCard(i, animate) {
    goTo(i, false);
    const root = document.documentElement;
    const offset = parseFloat(getComputedStyle(root).scrollPaddingTop) || 0;
    const top = window.scrollY + cards[i].getBoundingClientRect().top - offset;
    if (animate && !reduceMotion.matches) {
      window.scrollTo({ top, behavior: 'smooth' });
    } else {
      // Il CSS ha scroll-behavior: smooth: lo si spegne per un attimo
      root.style.scrollBehavior = 'auto';
      window.scrollTo(0, top);
      root.style.scrollBehavior = '';
    }
  }

  document.addEventListener('click', (event) => {
    if (!phone.matches) return;
    const link = event.target.closest('a[href^="#"]');
    if (!link) return;
    const i = indexOfHash(link.getAttribute('href'));
    if (i < 0) return;
    event.preventDefault();
    showCard(i, true);
    // L'indirizzo mostra comunque la scheda scelta (utile per condividerlo)
    history.pushState(null, '', '#' + cards[i].id);
  });

  // Pagina aperta direttamente con #style-... oppure tasti Avanti/Indietro
  const fromLocation = () => {
    const i = indexOfHash(location.hash);
    if (i >= 0 && phone.matches) showCard(i, false);
  };
  window.addEventListener('popstate', fromLocation);
  window.addEventListener('hashchange', fromLocation);
  if (document.readyState === 'complete') fromLocation();
  else window.addEventListener('load', fromLocation, { once: true });

  // Girando il telefono la scheda visibile resta la stessa
  window.addEventListener('resize', () => {
    if (phone.matches && active >= 0) list.scrollLeft = leftOf(active);
  });

  markActive(0);
}

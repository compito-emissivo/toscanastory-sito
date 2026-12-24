/* Barra in alto: menu su telefono e logo che compare dopo la copertina. */

/**
 * Menu a tutto schermo su telefono e tablet.
 * Si apre col pulsante, si chiude con Esc, con un link o col pulsante stesso.
 */
export function initMenu() {
  const toggle = document.querySelector('[data-menu-toggle]');
  const menu = document.querySelector('[data-menu]');
  if (!toggle || !menu) return;

  const desktop = window.matchMedia('(min-width: 64em)');

  const setOpen = (open) => {
    toggle.setAttribute('aria-expanded', String(open));
    // Etichette nella lingua della pagina (attributi data-label-*)
    toggle.textContent = open ? (toggle.dataset.labelClose || 'Close') : (toggle.dataset.labelOpen || 'Menu');
    menu.toggleAttribute('data-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) menu.querySelector('a')?.focus();
  };

  toggle.addEventListener('click', () => {
    setOpen(toggle.getAttribute('aria-expanded') !== 'true');
  });

  // Un link porta alla sezione: il menu si chiude. Vale per tutta la barra, perché
  // anche il logo, che sta fuori dal menu, riporta in un punto della pagina.
  const header = menu.closest('[data-header]') || menu;
  header.addEventListener('click', (event) => {
    if (event.target.closest('a') && menu.hasAttribute('data-open')) setOpen(false);
  });

  // Esc chiude e riporta il focus sul pulsante
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.hasAttribute('data-open')) {
      setOpen(false);
      toggle.focus();
    }
  });

  // Passando a desktop il menu torna normale
  desktop.addEventListener('change', () => setOpen(false));
}

/**
 * Il logo piccolo nella barra resta nascosto finché la copertina
 * (che ha già il logo grande) è visibile.
 */
export function initCoverLogo() {
  const header = document.querySelector('[data-header]');
  const cover = document.querySelector('[data-cover]');
  if (!header || !cover || !('IntersectionObserver' in window)) return;

  const observer = new IntersectionObserver(
    ([entry]) => header.classList.toggle('is-on-cover', entry.isIntersecting),
    { rootMargin: '-40% 0px 0px 0px' } // il logo compare quando la copertina è quasi uscita
  );
  observer.observe(cover);
}

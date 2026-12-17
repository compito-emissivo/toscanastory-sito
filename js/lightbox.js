/* Galleria a schermo intero: un clic su una foto la apre grande.
   Frecce (tasti o pulsanti) e swipe passano alle altre foto della pagina; Esc chiude.
   Senza JavaScript il link apre comunque la foto grande. */

export function initLightbox() {
  const links = [...document.querySelectorAll('a[data-lightbox]')];
  if (!links.length || typeof HTMLDialogElement !== 'function') return;

  // Testi dei pulsanti nella lingua della pagina
  let t = { close: 'Close', prev: 'Previous photo', next: 'Next photo', of: 'of' };
  try { t = { ...t, ...JSON.parse(document.body.dataset.lightboxLabels || '{}') }; } catch { /* restano quelli inglesi */ }

  const dialog = document.createElement('dialog');
  dialog.className = 'lightbox';
  dialog.setAttribute('aria-label', 'Photo');
  dialog.innerHTML = `
    <div class="lightbox__bar">
      <span class="lightbox__count" aria-live="polite"></span>
      <button type="button" class="lightbox__close"></button>
    </div>
    <div class="lightbox__stage">
      <button type="button" class="lightbox__nav lightbox__nav--prev">‹</button>
      <img class="lightbox__img" alt="">
      <button type="button" class="lightbox__nav lightbox__nav--next">›</button>
    </div>
    <p class="lightbox__caption"></p>`;
  document.body.append(dialog);

  const img = dialog.querySelector('.lightbox__img');
  const caption = dialog.querySelector('.lightbox__caption');
  const count = dialog.querySelector('.lightbox__count');
  const btnClose = dialog.querySelector('.lightbox__close');
  const btnPrev = dialog.querySelector('.lightbox__nav--prev');
  const btnNext = dialog.querySelector('.lightbox__nav--next');
  btnClose.textContent = t.close;
  btnPrev.setAttribute('aria-label', t.prev);
  btnNext.setAttribute('aria-label', t.next);

  let index = 0;
  let opener = null;

  const show = (i) => {
    index = (i + links.length) % links.length;
    const link = links[index];
    const thumb = link.querySelector('img');
    const text = link.closest('figure')?.querySelector('figcaption')?.textContent.trim() || thumb?.alt || '';
    img.src = link.href;
    img.alt = thumb?.alt || '';
    caption.textContent = text;
    count.textContent = `${index + 1} ${t.of} ${links.length}`;
  };

  const open = (i, from) => {
    opener = from;
    show(i);
    dialog.showModal(); // gestisce focus e tasto Esc
    document.body.style.overflow = 'hidden';
  };

  links.forEach((link, i) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      open(i, link);
    });
  });

  btnClose.addEventListener('click', () => dialog.close());
  btnPrev.addEventListener('click', () => show(index - 1));
  btnNext.addEventListener('click', () => show(index + 1));

  // Clic sullo sfondo scuro: chiude
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog || event.target.classList.contains('lightbox__stage')) dialog.close();
  });

  dialog.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') show(index - 1);
    if (event.key === 'ArrowRight') show(index + 1);
  });

  // Alla chiusura il focus torna sulla foto da cui si era partiti
  dialog.addEventListener('close', () => {
    document.body.style.overflow = '';
    opener?.focus();
  });

  // Swipe su telefono
  let startX = null;
  dialog.addEventListener('pointerdown', (event) => { startX = event.clientX; });
  dialog.addEventListener('pointerup', (event) => {
    if (startX === null) return;
    const dx = event.clientX - startX;
    startX = null;
    if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
  });
}

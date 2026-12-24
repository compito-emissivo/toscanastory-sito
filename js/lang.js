/* Selettore lingua: passando all'altra lingua si resta nella stessa sezione.
   Gli id delle sezioni sono uguali in tutte le lingue (#event-styles, #lets-talk...). */

export function initLangSwitch() {
  const links = document.querySelectorAll('[data-lang-link]');
  const sections = document.querySelectorAll('main section[id]');
  if (!links.length || !sections.length) return;

  links.forEach((link) => {
    link.addEventListener('click', () => {
      const current = currentSectionId(sections);
      const url = new URL(link.href, window.location.href);
      url.hash = current && current !== 'top' ? current : '';
      link.href = url.href;
    });
  });
}

/** Restituisce l'id dell'ultima sezione il cui inizio è sopra metà schermo. */
function currentSectionId(sections) {
  const middle = window.innerHeight / 2;
  let id = null;
  sections.forEach((section) => {
    if (section.getBoundingClientRect().top <= middle) id = section.id;
  });
  return id;
}

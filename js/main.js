/* Avvio: segnala che JS è attivo e carica i moduli della pagina. */
import { initMenu, initCoverLogo } from './nav.js';
import { initLangSwitch } from './lang.js';
import { initLightbox } from './lightbox.js';
import { initForm } from './form.js';

document.documentElement.classList.add('js');

initMenu();
initCoverLogo();
initLangSwitch();
initLightbox();
initForm();

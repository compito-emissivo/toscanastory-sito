/* Avvio: segnala che JS è attivo e carica i moduli della pagina. */
import { initMenu, initCoverLogo } from './nav.js';
import { initLangSwitch } from './lang.js';
import { initLightbox } from './lightbox.js';
import { initForm } from './form.js';
import { initStyles } from './styles.js';

document.documentElement.classList.add('js');

initMenu();
initCoverLogo();
initLangSwitch();
initLightbox();
initForm();
initStyles();

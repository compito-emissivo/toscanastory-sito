/* Avvio: segnala che JS è attivo e carica i moduli della pagina. */
/* Versione dei file (?v=...): va cambiata in tutte le pagine e qui sotto a ogni modifica di CSS o JS, così i telefoni scaricano i file nuovi invece di usare quelli in memoria. */
import { initMenu, initCoverLogo } from './nav.js?v=20261229a';
import { initLangSwitch } from './lang.js?v=20261229a';
import { initLightbox } from './lightbox.js?v=20261229a';
import { initForm } from './form.js?v=20261229a';
import { initPickers } from './pickers.js?v=20261229a';
import { initStyles } from './styles.js?v=20261229a';

document.documentElement.classList.add('js');

initMenu();
initCoverLogo();
initLangSwitch();
initLightbox();
initForm();
initPickers(); // dopo initForm: usa il primo giorno utile che mette lì
initStyles();

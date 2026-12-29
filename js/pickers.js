/* Tendina "Tipo di evento" e calendario "Data indicativa" del modulo, con lo stile del sito.

   La risposta sta sempre nel campo vero del browser (<select>, <input type="date">): è lui che parte
   con il modulo. Qui gli si mette davanti una "faccia" (testo e freccina), uguale su tutti gli schermi:
   - computer: la faccia è un pulsante e le scelte si aprono dentro la riga della tabella;
   - telefono e tablet: sopra la faccia c'è il campo vero, trasparente. Toccandolo si aprono
     la tendina e il calendario del telefono, più comodi per il dito.
   Senza JavaScript restano i campi normali del browser. */

// Telefoni e tablet si riconoscono dal sistema (l'iPad si presenta come un Mac, ma con lo schermo tattile).
// Nel dubbio si usa il pannello del sito, che funziona anche con il dito.
const { userAgent, maxTouchPoints } = navigator;
const ON_PHONE = /Android|iPhone|iPod|iPad/.test(userAgent) || (/Macintosh/.test(userAgent) && maxTouchPoints > 1);

const ARROW = '<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="m2.5 5.25 5.5 5.5 5.5-5.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';

export function initPickers() {
  const form = document.querySelector('[data-form]');
  if (!form) return;

  // Parole nella lingua della pagina (attributo data-labels del modulo)
  let t = { choose: 'Choose…', clear: 'Clear', prev: 'Previous month', next: 'Next month', months: 'Months' };
  try { t = { ...t, ...JSON.parse(form.dataset.labels || '{}') }; } catch { /* restano quelle inglesi */ }

  const rows = [...form.querySelectorAll('[data-picker]')].map((input) => (
    input.dataset.picker === 'date' ? dateRow(input, t) : listRow(input, t)
  ));

  form.dataset.pickers = ON_PHONE ? 'native' : 'custom'; // lo legge il CSS

  // Tornando indietro col browser i campi possono essere già compilati
  window.addEventListener('pageshow', () => rows.forEach((row) => row.sync()));
}

/* ---------- Parte comune: faccia e pannello che si apre dentro la riga ---------- */

let openRow = null; // al massimo una riga aperta per volta

/**
 * @param input  campo vero del browser
 * @param t      parole nella lingua della pagina
 * @param text   funzione che dà il testo della risposta ('' = nessuna)
 */
function createRow(input, t, text) {
  const field = input.closest('.field');
  const label = field.querySelector('label');
  label.id = `${input.id}-label`;

  const box = document.createElement('div');
  box.className = 'picker';
  const face = document.createElement('button');
  face.type = 'button';
  face.className = 'picker__face';
  face.innerHTML = `<span class="picker__value" id="${input.id}-value"></span>${ARROW}`;
  input.replaceWith(box);
  box.append(input, face);

  const panel = document.createElement('div');
  panel.className = 'panel';
  const inner = document.createElement('div');
  inner.className = 'panel__inner';
  inner.id = `${input.id}-panel`;
  panel.append(inner);

  const row = {
    field, panel, face, inner, label,
    onOpen() {}, // lo riempiono tendina e calendario
    isOpen: () => openRow === row,

    /** Riscrive la faccia con la risposta del campo vero. */
    sync() {
      const answer = text();
      face.firstElementChild.textContent = answer || t.choose;
      face.classList.toggle('is-empty', !answer);
    },

    /** Dà la risposta al campo vero, come se l'avesse scritta la persona. */
    answer(change) {
      change();
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
      row.close();
      face.focus({ preventScroll: true });
    },

    open() {
      if (row.isOpen()) return;
      // Se si chiude una riga più in alto, questa salirà di altrettanto
      const above = openRow && (openRow.field.compareDocumentPosition(field) & Node.DOCUMENT_POSITION_FOLLOWING);
      const shift = above ? openRow.panel.offsetHeight : 0;
      openRow?.close();
      openRow = row;
      field.classList.add('is-open');
      face.setAttribute('aria-expanded', 'true');
      face.focus({ preventScroll: true }); // Safari e Firefox su Mac non danno il focus al pulsante cliccato
      row.onOpen();
      reveal(shift);
    },

    close() {
      if (!row.isOpen()) return;
      openRow = null;
      field.classList.remove('is-open');
      face.setAttribute('aria-expanded', 'false');
    },
  };

  // Se il pannello finirebbe sotto il bordo dello schermo, la pagina sale quanto basta
  function reveal(shift) {
    const header = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
    const top = field.getBoundingClientRect().top - shift - header;
    const bottom = panel.getBoundingClientRect().top - shift + inner.scrollHeight + 24 - window.innerHeight;
    if (bottom > 0) window.scrollBy({ top: Math.min(bottom, Math.max(top, 0)) }); // dolce o no lo decide il CSS
  }

  input.addEventListener('input', row.sync);
  input.addEventListener('change', row.sync);
  row.sync();

  // Sul telefono la faccia è solo un disegno: la persona tocca, e il lettore di schermo legge, il campo vero
  if (ON_PHONE) {
    face.tabIndex = -1;
    face.setAttribute('aria-hidden', 'true');
    return row;
  }

  field.append(panel);
  face.setAttribute('aria-expanded', 'false');
  face.setAttribute('aria-controls', inner.id);
  if (input.hasAttribute('aria-describedby')) face.setAttribute('aria-describedby', input.getAttribute('aria-describedby'));

  // Clic sull'etichetta: il campo vero è nascosto, quindi si va sulla faccia
  label.addEventListener('click', (event) => {
    event.preventDefault();
    face.focus();
  });

  // Passando con la tastiera a un altro campo il pannello si chiude
  field.addEventListener('focusout', (event) => {
    if (!pressing && event.relatedTarget && !field.contains(event.relatedTarget)) row.close();
  });

  return row;
}

// Col mouse invece si chiude solo a clic finito: altrimenti quello che si sta cliccando
// più in basso (per esempio "Invia") si sposterebbe sotto il puntatore e il clic andrebbe perso.
let pressing = false;
document.addEventListener('pointerdown', () => { pressing = true; }, true);
['pointerup', 'pointercancel'].forEach((type) => {
  document.addEventListener(type, () => { setTimeout(() => { pressing = false; }); }, true);
});
document.addEventListener('click', (event) => {
  // isConnected: i giorni appena ridisegnati non sono più nella pagina, ma il clic era dentro la riga
  if (openRow && event.target.isConnected && !openRow.field.contains(event.target)) openRow.close();
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape' || !openRow) return;
  const { face } = openRow;
  openRow.close();
  face.focus({ preventScroll: true });
});

/* ---------- Tendina ---------- */

function listRow(select, t) {
  const row = createRow(select, t, () => (select.value ? select.selectedOptions[0].text : ''));
  if (ON_PHONE) return row;
  const { face, inner, label } = row;

  inner.classList.add('list');
  inner.setAttribute('role', 'listbox');
  inner.setAttribute('aria-labelledby', label.id);
  face.setAttribute('role', 'combobox');
  face.setAttribute('aria-haspopup', 'listbox');
  face.setAttribute('aria-labelledby', label.id);

  // Le voci sono quelle del <select>, con gli stessi gruppi
  const items = [];
  const add = (parent, text, index, className = 'list__item') => {
    const item = document.createElement('div');
    item.className = className;
    item.id = `${select.id}-${index}`;
    item.setAttribute('role', 'option');
    item.textContent = text;
    item.dataset.index = index;
    parent.append(item);
    items.push(item);
    return item;
  };
  [...select.children].forEach((child) => {
    if (child.tagName === 'OPTGROUP') {
      const group = document.createElement('div');
      group.className = 'list__group';
      group.setAttribute('role', 'group');
      group.setAttribute('aria-label', child.label);
      const title = document.createElement('p');
      title.className = 'list__title';
      title.setAttribute('aria-hidden', 'true'); // il nome del gruppo lo dà già aria-label
      title.textContent = child.label;
      group.append(title);
      [...child.children].forEach((option) => add(group, option.text, option.index));
      inner.append(group);
    } else if (child.value) {
      add(inner, child.text, child.index);
    }
  });
  // "Cancella" riporta il campo a "Scegli…": serve solo se c'è già una scelta
  const clear = add(inner, t.clear, 0, 'list__item panel__clear');

  let active = null;   // voce evidenziata, col mouse o con le frecce
  let byKeyboard = false;
  const usable = () => items.filter((item) => !item.hidden);

  const setActive = (item, keyboard = false) => {
    active?.classList.remove('is-active');
    active = item || null;
    byKeyboard = keyboard && Boolean(active);
    active?.classList.add('is-active');
    if (active) face.setAttribute('aria-activedescendant', active.id);
    else face.removeAttribute('aria-activedescendant');
    if (byKeyboard) active.scrollIntoView({ block: 'nearest' });
  };

  const choose = (item) => row.answer(() => { select.selectedIndex = Number(item.dataset.index); });

  row.onOpen = () => {
    clear.hidden = !select.value;
    items.forEach((item) => {
      item.setAttribute('aria-selected', String(item !== clear && Number(item.dataset.index) === select.selectedIndex));
    });
    setActive(items.find((item) => item.getAttribute('aria-selected') === 'true'));
  };

  // Clic col mouse: apre e chiude. Invio e Spazio arrivano qui come clic con detail 0:
  // aprono la tendina oppure, se è aperta, scelgono la voce evidenziata.
  face.addEventListener('click', (event) => {
    if (!row.isOpen()) row.open();
    else if (event.detail === 0 && active) choose(active);
    else row.close();
  });

  inner.addEventListener('mousedown', (event) => event.preventDefault()); // il focus resta sulla faccia
  inner.addEventListener('mousemove', (event) => {
    const item = event.target.closest('[role="option"]');
    if (item !== active) setActive(item);
  });
  inner.addEventListener('click', (event) => {
    const item = event.target.closest('[role="option"]');
    if (item) choose(item);
  });

  // Digitando le prime lettere si salta alla voce
  let typed = '';
  let timer;
  const search = (letter) => {
    clearTimeout(timer);
    timer = setTimeout(() => { typed = ''; }, 600);
    typed += letter.toLowerCase();
    const list = usable().filter((item) => item !== clear);
    const from = list.indexOf(active);
    const same = [...typed].every((c) => c === typed[0]); // la stessa lettera ripetuta passa alla voce dopo
    const query = same ? typed[0] : typed;
    const order = [...list.slice(from + (same ? 1 : 0)), ...list.slice(0, Math.max(from, 0) + (same ? 1 : 0))];
    const match = order.find((item) => item.textContent.toLowerCase().startsWith(query));
    if (match) setActive(match, true);
  };

  face.addEventListener('keydown', (event) => {
    const { key } = event;
    if (event.ctrlKey || event.metaKey || event.altKey) return;
    const letter = key.length === 1 && key !== ' ';
    if (!row.isOpen()) {
      if (key === 'ArrowDown' || key === 'ArrowUp') { event.preventDefault(); row.open(); }
      if (letter) { row.open(); search(key); }
      return;
    }
    if (key === 'Tab') { if (byKeyboard) choose(active); return; } // poi il focus passa al campo dopo
    if (letter) { search(key); return; }

    const list = usable();
    const at = list.indexOf(active);
    const move = {
      ArrowDown: at + 1,
      ArrowUp: at < 0 ? list.length - 1 : at - 1,
      Home: 0,
      End: list.length - 1,
    }[key];
    if (move !== undefined) {
      event.preventDefault();
      setActive(list[Math.min(Math.max(move, 0), list.length - 1)], true);
    }
    // Destra e sinistra: stessa riga dell'altra colonna
    if (key === 'ArrowRight' || key === 'ArrowLeft') {
      event.preventDefault();
      const groups = [...inner.querySelectorAll('[role="group"]')];
      const here = groups.findIndex((group) => group.contains(active));
      const there = groups[here + (key === 'ArrowRight' ? 1 : -1)];
      if (here < 0 || !there) return;
      const line = [...groups[here].querySelectorAll('[role="option"]')].indexOf(active);
      const column = there.querySelectorAll('[role="option"]');
      setActive(column[Math.min(line, column.length - 1)], true);
    }
  });

  return row;
}

/* ---------- Calendario ---------- */

// Le date si costruiscono a mezzogiorno: così il cambio dell'ora non sposta mai il giorno
const day = (y, m, d) => new Date(y, m, d, 12);
const pad = (n) => String(n).padStart(2, '0');
const toISO = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const fromISO = (iso) => { const [y, m, d] = iso.split('-').map(Number); return day(y, m - 1, d); };
const lastDay = (y, m) => day(y, m + 1, 0).getDate();
const weekday = (date) => (date.getDay() + 6) % 7; // 0 = lunedì
/** Stesso giorno, n mesi dopo (il 31 diventa 30 o 28 se il mese è più corto). */
const addMonths = (date, n) => {
  const y = date.getFullYear();
  const m = date.getMonth() + n;
  return day(y, m, Math.min(date.getDate(), lastDay(y, m)));
};

function dateRow(input, t) {
  // Nomi di mesi e giorni li dà il browser, nella lingua della pagina
  const lang = document.documentElement.lang === 'it' ? 'it-IT' : 'en-GB';
  const format = (options) => { const f = new Intl.DateTimeFormat(lang, options); return (date) => f.format(date); };
  const fullDate = format({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  const monthYear = format({ month: 'long', year: 'numeric' });
  const monthShort = format({ month: 'short' });
  const dayShort = format({ weekday: 'short' });
  const dayLong = format({ weekday: 'long' });

  const row = createRow(input, t, () => (input.value ? fullDate(fromISO(input.value)) : ''));
  if (ON_PHONE) return row;
  const { face, inner, label } = row;
  face.setAttribute('aria-labelledby', `${label.id} ${input.id}-value`);

  const week = [...Array(7).keys()].map((i) => day(2024, 0, 1 + i)); // il 1° gennaio 2024 era lunedì
  inner.classList.add('cal');
  inner.setAttribute('role', 'group');
  inner.setAttribute('aria-labelledby', label.id);
  inner.innerHTML = `
    <p class="cal__title" id="${input.id}-title" aria-live="polite"></p>
    <div class="cal__arrows">
      <button type="button" aria-label="${t.prev}">${ARROW}</button>
      <button type="button" aria-label="${t.next}">${ARROW}</button>
    </div>
    <table class="cal__days" role="grid" aria-labelledby="${input.id}-title">
      <thead><tr>${week.map((d) => `<th scope="col" abbr="${dayLong(d)}">${dayShort(d)}</th>`).join('')}</tr></thead>
      <tbody></tbody>
    </table>
    <div class="cal__months" role="group" aria-label="${t.months}">
      ${'<button type="button"></button>'.repeat(12)}
    </div>
    <button type="button" class="panel__clear">${t.clear}</button>`;
  const title = inner.querySelector('.cal__title');
  const [prev, next] = inner.querySelectorAll('.cal__arrows button');
  const grid = inner.querySelector('tbody');
  const months = [...inner.querySelectorAll('.cal__months button')];
  const clear = inner.querySelector('.panel__clear');

  // Limiti: gli stessi del campo vero (il primo giorno utile, oggi, lo mette js/form.js)
  const min = () => input.min;
  const max = () => input.max;
  const inRange = (iso) => iso >= min() && iso <= max();

  let cursor; // giorno su cui ci si trova: decide anche il mese che si vede

  const moveTo = (date, focus = false) => {
    let iso = toISO(date);
    if (iso < min()) iso = min();
    if (iso > max()) iso = max();
    cursor = fromISO(iso);
    render();
    if (focus) grid.querySelector('[tabindex="0"]')?.focus({ preventScroll: true });
  };

  function render() {
    const y = cursor.getFullYear();
    const m = cursor.getMonth();
    const here = toISO(cursor);
    const today = toISO(new Date());
    title.textContent = monthYear(cursor);

    // Sempre 6 settimane: cambiando mese il modulo sotto non si sposta
    const first = weekday(day(y, m, 1));
    const count = lastDay(y, m);
    const lines = [...Array(6).keys()].map((line) => {
      const tr = document.createElement('tr');
      for (let i = 0; i < 7; i += 1) {
        const td = tr.insertCell();
        const n = line * 7 + i - first + 1;
        if (n >= 1 && n <= count) {
          const date = day(y, m, n);
          const iso = toISO(date);
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'cal__day';
          button.textContent = n;
          button.dataset.date = iso;
          button.tabIndex = iso === here ? 0 : -1;
          button.disabled = !inRange(iso);
          button.setAttribute('aria-label', fullDate(date));
          if (iso === today) button.setAttribute('aria-current', 'date');
          td.setAttribute('aria-selected', String(iso === input.value));
          td.append(button);
        }
      }
      return tr;
    });
    grid.replaceChildren(...lines);

    // Frecce spente all'inizio e alla fine (restano raggiungibili: il focus non si perde)
    prev.setAttribute('aria-disabled', String(!(toISO(day(y, m, 1)) > min())));
    next.setAttribute('aria-disabled', String(!(toISO(day(y, m, count)) < max())));

    months.forEach((button, i) => {
      const date = day(y, i, 1);
      button.textContent = monthShort(date).slice(0, 3); // sempre tre lettere: in inglese settembre sarebbe "Sept"
      button.setAttribute('aria-label', monthYear(date));
      button.disabled = toISO(day(y, i, lastDay(y, i))) < min() || toISO(date) > max();
      button.setAttribute('aria-current', String(i === m));
      button.tabIndex = i === m ? 0 : -1;
    });
    clear.hidden = !input.value;
  }

  row.onOpen = () => {
    let start = input.value ? fromISO(input.value) : fromISO(min());
    // Negli ultimi giorni del mese si parte dal mese dopo: quello in corso sarebbe quasi tutto spento
    if (!input.value && lastDay(start.getFullYear(), start.getMonth()) - start.getDate() < 7) {
      start = day(start.getFullYear(), start.getMonth() + 1, 1);
    }
    moveTo(start, true);
  };

  face.addEventListener('click', () => { if (row.isOpen()) row.close(); else row.open(); });
  face.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowDown' && !row.isOpen()) { event.preventDefault(); row.open(); }
  });

  grid.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (button) row.answer(() => { input.value = button.dataset.date; });
  });
  clear.addEventListener('click', () => row.answer(() => { input.value = ''; }));

  [[prev, -1], [next, 1]].forEach(([button, step]) => {
    button.addEventListener('click', () => {
      if (button.getAttribute('aria-disabled') === 'false') moveTo(addMonths(cursor, step));
    });
  });

  // Tastiera sui giorni: frecce, Inizio/Fine (settimana), Pag su/giù (mese), con Maiusc (anno)
  grid.addEventListener('keydown', (event) => {
    const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
    let date = null;
    if (step) date = day(cursor.getFullYear(), cursor.getMonth(), cursor.getDate() + step);
    if (event.key === 'Home') date = day(cursor.getFullYear(), cursor.getMonth(), cursor.getDate() - weekday(cursor));
    if (event.key === 'End') date = day(cursor.getFullYear(), cursor.getMonth(), cursor.getDate() + 6 - weekday(cursor));
    if (event.key === 'PageUp') date = addMonths(cursor, event.shiftKey ? -12 : -1);
    if (event.key === 'PageDown') date = addMonths(cursor, event.shiftKey ? 12 : 1);
    if (!date) return;
    event.preventDefault();
    moveTo(date, true);
  });

  // Mesi dell'anno: un clic porta al mese; con la tastiera ci si muove con le frecce
  const showMonth = (i) => {
    const y = cursor.getFullYear();
    moveTo(day(y, i, Math.min(cursor.getDate(), lastDay(y, i))));
  };
  months.forEach((button, i) => {
    button.addEventListener('click', () => showMonth(i));
    button.addEventListener('keydown', (event) => {
      const step = { ArrowLeft: -1, ArrowUp: -1, ArrowRight: 1, ArrowDown: 1 }[event.key];
      if (!step) return;
      event.preventDefault();
      let to = i + step;
      while (months[to]?.disabled) to += step;
      if (!months[to]) return;
      showMonth(to);
      months[to].focus({ preventScroll: true });
    });
  });

  return row;
}

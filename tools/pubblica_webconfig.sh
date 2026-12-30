#!/usr/bin/env bash
# Aggiorna web.config (la configurazione del server Aruba) senza lasciare il sito rotto.
# Un web.config sbagliato blocca tutte le pagine: è successo il 17/12/2026. Per questo lo script:
#   1. scarica quello in uso, che diventa la copia di sicurezza, e l'originale di Aruba;
#   2. prepara quello nuovo: se è uguale a quello in uso, non tocca niente;
#   3. lo carica e apre alcuni indirizzi del sito;
#   4. se uno non risponde come deve, rimette subito la copia e si ferma con un errore.
#
# Lo chiama .github/workflows/pubblica.yml, che gli passa FTP_HOST, FTP_USER, FTP_PASSWORD e DIR (la cartella del sito).
# Non stampa mai il contenuto dei file: il repository è pubblico e i registri di GitHub anche.
set -uo pipefail

SITO="${SITO:-https://www.toscanastory.com}"
TMP=$(mktemp -d)

# Che cosa si apre dopo la modifica: codice giusto, indirizzo, testo che la pagina deve contenere (se serve)
CONTROLLI="
200 /                                     Toscana Story
200 /it/                                  Toscana Story
200 /assets/font/inter-tight-latin.woff2
405 /php/send.php
301 /public/
404 /pagina-che-non-esiste                page not found
"

# Comandi FTP: al primo che fallisce si ferma. Pochi tentativi: se Aruba non risponde lo si deve sapere subito.
ftp() {
  lftp -u "$FTP_USER","$FTP_PASSWORD" "$FTP_HOST" \
    -e "set cmd:fail-exit yes; set ftp:ssl-allow yes; set ssl:verify-certificate no; set net:timeout 20; set net:max-retries 3; $1; bye"
}

# Apre un indirizzo, tiene la pagina in $TMP/pagina e stampa il codice della risposta (000 = nessuna risposta)
apri() { curl -s -o "$TMP/pagina" --max-time 20 -w '%{http_code}' "$SITO$1"; }

rotto() { case "$1" in 5??|000|'') return 0 ;; *) return 1 ;; esac; }

# Fa tutti i controlli: 0 = tutto giusto, 1 = una risposta diversa dal previsto, 2 = il sito è rotto o non risponde
controlla() {
  local esito=0 atteso indirizzo testo codice
  while read -r atteso indirizzo testo; do
    [ -n "$atteso" ] || continue
    codice=$(apri "$indirizzo")
    # Un secondo tentativo, per non scambiare un intoppo della rete per un guasto
    if rotto "$codice"; then sleep 2; codice=$(apri "$indirizzo"); fi
    if [ "$codice" = "$atteso" ] && { [ -z "$testo" ] || grep -qF "$testo" "$TMP/pagina"; }; then
      echo "  bene  $codice $indirizzo"
    else
      echo "  MALE  $codice $indirizzo (doveva essere $atteso${testo:+, con \"$testo\"})"
      if rotto "$codice"; then return 2; fi
      esito=1
    fi
  done <<< "$CONTROLLI"
  return $esito
}

# ---------- 1. Copia di quello in uso, e originale ----------
ftp "get ${DIR}web.config -o $TMP/in-uso.config; get ${DIR}web.config.vecchio-sito -o $TMP/originale.config"
if [ ! -s "$TMP/in-uso.config" ] || [ ! -s "$TMP/originale.config" ]; then
  echo "::error::Non riesco a scaricare web.config o web.config.vecchio-sito: lascio il server com'è."
  exit 1
fi

# ---------- 2. Quello nuovo ----------
python3 "$(dirname "$0")/prepara_webconfig.py" "$TMP/originale.config" "$TMP/nuovo.config" || exit 1
if cmp -s "$TMP/in-uso.config" "$TMP/nuovo.config"; then
  echo "web.config è già quello giusto: non lo tocco."
  exit 0
fi

# ---------- 3. Caricamento e controllo ----------
# Servono due controlli buoni di fila: il server può metterci qualche secondo a leggere il file nuovo.
echo "Carico il web.config nuovo e apro il sito"
if ftp "put $TMP/in-uso.config -o ${DIR}web.config.precedente; put $TMP/nuovo.config -o ${DIR}web.config"; then
  buoni=0
  pausa=2
  for _ in 1 2 3 4 5 6; do
    sleep $pausa
    pausa=10
    controlla
    esito=$?
    if [ $esito -eq 0 ]; then buoni=$((buoni + 1)); else buoni=0; fi
    if [ $buoni -eq 2 ]; then
      echo "web.config aggiornato: il sito risponde come deve."
      exit 0
    fi
    if [ $esito -eq 2 ]; then break; fi
  done
fi

# ---------- 4. Ritorno indietro ----------
echo "::error::Il web.config nuovo non va: rimetto quello di prima."
for _ in 1 2 3; do
  if ftp "put $TMP/in-uso.config -o ${DIR}web.config"; then
    sleep 2
    echo "Rimesso il web.config di prima. La home adesso risponde $(apri /)."
    exit 1
  fi
  sleep 5
done
echo "::error::Non riesco a rimettere il web.config di prima. Se il sito non si apre: in FileZilla rinominare web.config.precedente in web.config."
exit 1

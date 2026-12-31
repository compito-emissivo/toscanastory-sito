#!/usr/bin/env bash
# Carica su Aruba solo i file del sito nuovi o cambiati: le pagine rimaste uguali non vengono toccate.
# Le date non dicono quali sono (GitHub dà a tutti i file la data di adesso), quindi lo script:
#   1. scarica da Aruba i file del sito e li confronta con quelli da pubblicare;
#   2. carica quelli diversi o mancanti: prima stili, script e foto, poi le pagine,
#      così una pagina nuova non si apre mai con uno stile vecchio;
#   3. riscarica quelli appena caricati, per essere sicuro che siano arrivati giusti. Se no, riprova.
# Alla fine sul server ci sono gli stessi file di GitHub, anche se qualcuno ne aveva cambiato uno a mano.
# Non cancella niente: una pagina tolta dal sito va tolta dal server con una riga in pubblica.yml.
#
# Lo chiama .github/workflows/pubblica.yml, che gli passa FTP_HOST, FTP_USER, FTP_PASSWORD e DIR (la cartella del sito).
set -uo pipefail

cd "$(dirname "$0")/.." || exit 1
TMP=$(mktemp -d)

# Comandi FTP. Pochi tentativi: se Aruba non risponde lo si deve sapere subito.
# Qui non c'è "cmd:fail-exit yes" (come in pubblica_webconfig.sh): un file che manca fermerebbe anche tutti gli altri.
# Dopo tre minuti lo si ferma comunque: se la connessione cade a metà di una foto, lftp può restare appeso.
ftp() {
  timeout -k 5 180 lftp -u "$FTP_USER","$FTP_PASSWORD" "$FTP_HOST" \
    -e "set ftp:ssl-allow yes; set ssl:verify-certificate no; set net:timeout 20; set net:max-retries 3; $1; bye"
}

# Scarica da Aruba i file elencati in $1 e li confronta con i nostri.
# Quelli diversi o mancanti finiscono nell'elenco $TMP/diversi, e una copia da caricare in $TMP/prima o in $TMP/poi.
confronta() {
  local file
  rm -rf "$TMP/server" "$TMP/prima" "$TMP/poi"
  mkdir "$TMP/server" "$TMP/prima" "$TMP/poi"

  # Un solo comando per tutti i file, quattro alla volta
  printf 'get --parallel=4' > "$TMP/scarica"
  while IFS= read -r file; do
    mkdir -p "$TMP/server/$(dirname "$file")"
    printf ' "%s" -o "%s"' "$DIR$file" "$TMP/server/$file" >> "$TMP/scarica"
  done < "$1"
  # Un file nuovo sul server non c'è ancora: quell'errore è normale e non si mostra, gli altri sì.
  # Un file che non si riesce a scaricare risulta diverso e viene ricaricato: nel dubbio vale quello di GitHub.
  ftp "source $TMP/scarica" 2>&1 | grep -vE '550.*(cannot find|No such file)'

  : > "$TMP/diversi"
  while IFS= read -r file; do
    if cmp -s "$file" "$TMP/server/$file"; then continue; fi
    echo "$file" >> "$TMP/diversi"
    case "$file" in
      assets/*|css/*|js/*) cp --parents "$file" "$TMP/prima" ;;
      *)                   cp --parents "$file" "$TMP/poi" ;;
    esac
  done < "$1"
}

# Carica quello che ha preparato confronta(). Se il primo gruppo non arriva tutto, le pagine restano quelle di prima.
#   --overwrite     scrive sopra al file vecchio: cancellandolo prima, la pagina sparirebbe per un momento
#   --transfer-all  senza, salterebbe i file che dalla data e dalla grandezza gli sembrano uguali
#   --no-perms      l'FTP di Aruba Windows non accetta il cambio permessi (SITE CHMOD)
carica() {
  local mirror="mirror --reverse --overwrite --transfer-all --no-perms --parallel=4 --verbose"
  ftp "$mirror $TMP/prima/ $DIR && $mirror $TMP/poi/ $DIR"
}

# ---------- 1. Che cosa è cambiato ----------
# I file del sito: tutto il repository, tranne quello che serve solo a chi ci lavora.
# Nemmeno web.config passa da qui: lo carica pubblica_webconfig.sh.
find . -type f ! -path './.git/*' ! -path './.github/*' ! -path './tools/*' ! -path './foto-originali/*' \
  ! -name README.md ! -name .gitignore ! -name .htaccess ! -name web.config -printf '%P\n' | sort > "$TMP/sito"

if ! ftp "cd $DIR"; then
  echo "::error::Non riesco a entrare nella cartella del sito su Aruba: lascio tutto com'è."
  exit 1
fi
confronta "$TMP/sito"
cp "$TMP/diversi" "$TMP/cambiati"
QUANTI=$(wc -l < "$TMP/cambiati")
echo "File nuovi o cambiati: $QUANTI su $(wc -l < "$TMP/sito")"

# ---------- 2 e 3. Caricamento e controllo, al massimo tre volte ----------
for _ in 1 2 3; do
  if [ ! -s "$TMP/diversi" ]; then break; fi
  carica
  confronta "$TMP/cambiati"
done
if [ -s "$TMP/diversi" ]; then
  echo "::error::Dopo tre tentativi questi file non sono arrivati giusti su Aruba. Per riprovare: Actions, Pubblica su Aruba, Run workflow."
  cat "$TMP/diversi"
  exit 1
fi
echo "Sul server ci sono gli stessi file di GitHub."
echo "Sito pubblicato. File nuovi o cambiati: $QUANTI" >> "${GITHUB_STEP_SUMMARY:-/dev/null}"

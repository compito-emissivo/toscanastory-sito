"""Prepara il web.config per Aruba (IIS) partendo dall'originale del server.

Uso: python3 tools/prepara_webconfig.py originale.config nuovo.config

- Tiene tutto quello che c'era (es. system.web/compilation, che ad Aruba serve).
- Toglie solo le regole di rewrite che mandano verso la vecchia cartella public/
  e aggiunge il redirect 301 da /public/... alla nuova home.
- Per gli indirizzi che non esistono mostra 404.html e risponde con il codice 404.
- Aggiunge i tipi di file che IIS non conosce: .webp (foto) e .woff2 (font).
Stampa solo nomi di regole e sezioni, mai valori riservati (il repo è pubblico).
"""
import sys
import xml.etree.ElementTree as ET

src, dst = sys.argv[1], sys.argv[2]
tree = ET.parse(src)
root = tree.getroot()
ws = root.find("system.webServer")
if ws is None:
    ws = ET.SubElement(root, "system.webServer")

# 1. Regole verso public/: via
rules = ws.find("rewrite/rules")
if rules is not None:
    for rule in list(rules.findall("rule")):
        action = rule.find("action")
        url = (action.get("url", "") if action is not None else "").lower()
        if "public" in url:
            rules.remove(rule)
            print("Tolta la regola verso public/:", rule.get("name"))
        else:
            print("Regola mantenuta:", rule.get("name"))
    if len(rules) == 0:
        ws.remove(ws.find("rewrite"))

# 1b. Vecchio indirizzo /public/... -> nuova home (redirect permanente 301)
rw = ws.find("rewrite")
if rw is None:
    rw = ET.SubElement(ws, "rewrite")
rules = rw.find("rules")
if rules is None:
    rules = ET.SubElement(rw, "rules")
rule = ET.Element("rule", name="Vecchio sito public", stopProcessing="true")
ET.SubElement(rule, "match", url="^public(-vecchio)?(/.*)?$", ignoreCase="true")
# verso /index.html e non "/": chi ha in memoria il vecchio rinvio "/" → "/public/" non entra in un giro infinito
ET.SubElement(rule, "action", type="Redirect", url="/index.html", redirectType="Permanent")
rules.insert(0, rule)
print("Aggiunto il redirect /public/ e /public-vecchio/ -> /")

# 2. Tipi di file moderni (remove prima di add evita doppioni)
sc = ws.find("staticContent")
if sc is None:
    sc = ET.SubElement(ws, "staticContent")
for ext, mime in ((".webp", "image/webp"), (".woff2", "font/woff2")):
    for el in list(sc):
        if el.get("fileExtension") == ext:
            sc.remove(el)
    ET.SubElement(sc, "remove", fileExtension=ext)
    ET.SubElement(sc, "mimeMap", fileExtension=ext, mimeType=mime)

# 3. Pagina "non trovata" personalizzata (404.html), con il codice 404: è quello che dice a Google "qui non c'è niente".
#    responseMode="File" lascia il codice 404. Con "ExecuteURL" la pagina era la stessa, ma il server rispondeva 200 ("esiste").
#    Il percorso parte dalla cartella del sito e va scritto senza barra davanti: con la barra il server non trova il file.
he = ws.find("httpErrors")
if he is None:
    he = ET.SubElement(ws, "httpErrors")
he.set("errorMode", "Custom")
he.set("existingResponse", "Auto")
for el in list(he):
    if el.get("statusCode") == "404":
        he.remove(el)
ET.SubElement(he, "remove", statusCode="404", subStatusCode="-1")
ET.SubElement(he, "error", statusCode="404", path="404.html", responseMode="File")
print("Aggiunta la pagina 404 personalizzata, con codice 404")

tree.write(dst, encoding="utf-8", xml_declaration=True)
print("Sezioni del nuovo web.config:", sorted({el.tag for el in root.iter()}))

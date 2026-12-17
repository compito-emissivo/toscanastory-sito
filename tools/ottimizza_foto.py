"""Ottimizza le foto del sito.

Legge gli originali in foto-originali/ e crea in assets/img/ le versioni per il web:
WebP in due larghezze più un JPEG di riserva alla larghezza maggiore.
Le foto già pronte non vengono rifatte (a meno di --tutte).

Uso:  python tools/ottimizza_foto.py            (dalla cartella del sito)
      python tools/ottimizza_foto.py --tutte   (rifà tutto)
Serve Pillow:  pip install Pillow
"""
import sys
from pathlib import Path
from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / 'foto-originali'
OUT = ROOT / 'assets' / 'img'

# Larghezze per tipo di foto: le schede "style-" sono più piccole nella pagina
def larghezze(nome: str) -> tuple[int, int]:
    return (480, 960) if nome.startswith('style-') else (600, 1200)

def salva(im: Image.Image, larghezza: int, base: str, rifai: bool) -> None:
    w, h = im.size
    lw = min(larghezza, w)  # mai ingrandire: la larghezza reale finisce nel nome del file
    webp = OUT / f'{base}-{lw}.webp'
    if webp.exists() and not rifai:
        return
    r = im if lw == w else im.resize((lw, round(h * lw / w)), Image.LANCZOS)
    r.save(webp, 'WEBP', quality=72, method=4)
    print('  ', webp.name)

def main() -> None:
    rifai = '--tutte' in sys.argv
    OUT.mkdir(parents=True, exist_ok=True)
    foto = sorted(p for p in SRC.iterdir() if p.suffix.lower() in {'.jpg', '.jpeg', '.png'})
    for p in foto:
        base = p.stem.lower().replace(' ', '-')
        piccola, grande = larghezze(base)
        im = ImageOps.exif_transpose(Image.open(p)).convert('RGB')
        print(base)
        salva(im, piccola, base, rifai)
        salva(im, grande, base, rifai)
        # JPEG di riserva per i browser senza WebP
        lw = min(grande, im.size[0])
        jpg = OUT / f'{base}-{lw}.jpg'
        if rifai or not jpg.exists():
            r = im if lw == im.size[0] else im.resize((lw, round(im.size[1] * lw / im.size[0])), Image.LANCZOS)
            r.save(jpg, 'JPEG', quality=75, progressive=True)
            print('  ', jpg.name)

if __name__ == '__main__':
    main()

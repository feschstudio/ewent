#!/usr/bin/env python3
"""Event-Bild fuer ewent. vorbereiten: laden, verkleinern, als JPEG speichern.

Aufruf:  python3 tools/prep-image.py <URL-oder-Datei> <ziel-name>
Ergebnis: data/images/<ziel-name>.jpg  (lange Kante max. 1200 px, Ziel <= 140 KB)
Gibt den Pfad relativ zu data/ aus, z. B. images/kremser-adventzauber.jpg
Dieser Wert kommt in seed-events.json als "image".
"""
import io, os, re, subprocess, sys

try:
    from PIL import Image, ImageOps
except ImportError:
    subprocess.check_call([sys.executable, "-m", "pip", "install", "--quiet", "--break-system-packages", "pillow"])
    from PIL import Image, ImageOps

MAX_EDGE = 1200
MAX_BYTES = 140 * 1024
OUT_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "data", "images")


def load(src):
    if re.match(r"^https?://", src):
        import urllib.request
        req = urllib.request.Request(src, headers={"User-Agent": "ewent-bildprep/1.0"})
        with urllib.request.urlopen(req, timeout=30) as r:
            return r.read()
    with open(src, "rb") as f:
        return f.read()


def main():
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    src, name = sys.argv[1], re.sub(r"[^a-z0-9-]+", "-", sys.argv[2].lower()).strip("-")
    im = ImageOps.exif_transpose(Image.open(io.BytesIO(load(src))))
    if im.mode in ("RGBA", "LA", "P"):
        im = im.convert("RGBA")
        bg = Image.new("RGB", im.size, (255, 255, 255))
        bg.paste(im, mask=im.split()[-1])
        im = bg
    else:
        im = im.convert("RGB")
    im.thumbnail((MAX_EDGE, MAX_EDGE), Image.LANCZOS)
    os.makedirs(OUT_DIR, exist_ok=True)
    path = os.path.join(OUT_DIR, name + ".jpg")
    for q in (82, 76, 70, 64, 58, 50):
        buf = io.BytesIO()
        im.save(buf, "JPEG", quality=q, optimize=True, progressive=True)
        if buf.tell() <= MAX_BYTES:
            break
    with open(path, "wb") as f:
        f.write(buf.getvalue())
    print("images/%s.jpg  (%dx%d, %d KB, q%d)" % (name, im.width, im.height, buf.tell() // 1024, q), file=sys.stderr)
    print("images/%s.jpg" % name)


main()

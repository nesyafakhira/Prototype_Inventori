"""Bangun master final logo sukulog: emblem (baut + suku/log), plate (horizontal), symbol (S)."""
from __future__ import annotations

from pathlib import Path
from brand_paths import hexagon, rounded_polygon, text_paths, text_width

OUT = Path("design/logo/final")
OUT.mkdir(parents=True, exist_ok=True)

SLATE = "#173B53"
AMBER = "#E0A23D"
INK = "#17232B"


def wrap(w: int, h: int, title: str, body: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" '
        f'role="img" aria-labelledby="title">\n'
        f'  <title id="title">{title}</title>\n'
        f'{body}\n'
        f'</svg>\n'
    )


def emblem_path() -> str:
    cx = cy = 128.0
    outer = hexagon(cx, cy, 112, 16, pointy_top=False)
    size, tracking = 62.0, 1.2
    glyphs = []
    for line, base in (("suku", 116.0), ("log", 175.0)):
        w = text_width(line, size, tracking)
        items, _ = text_paths(line, size, base, cx - w / 2, tracking)
        glyphs.extend(it["d"] for it in items)
    return outer + " " + " ".join(glyphs)


def plate_paths():
    W, H = 720, 256
    cx, cy = 360.0, 128.0
    top, bottom, left, right, inset = 38.0, 218.0, 22.0, 698.0, 90.0
    pts = [
        (left, cy),
        (left + inset, top),
        (right - inset, top),
        (right, cy),
        (right - inset, bottom),
        (left + inset, bottom),
    ]
    outer = rounded_polygon(pts, 22)
    size, tracking = 136.0, 2.4
    w = text_width("sukulog", size, tracking)
    items, _ = text_paths("sukulog", size, cy + 0.255 * size, cx - w / 2, tracking)
    return W, H, outer, items


def symbol_path() -> str:
    cx = cy = 128.0
    outer = hexagon(cx, cy, 112, 18, pointy_top=False)
    size = 150.0
    items, _ = text_paths("S", size, cy + 0.355 * size, cx - text_width("S", size) / 2, 0.0)
    return outer + " " + " ".join(it["d"] for it in items)


def main() -> None:
    # 1. Emblem utama (heksagon baut, tulisan suku/log terpotong sebagai lubang)
    emblem = emblem_path()
    (OUT / "sukulog-emblem.svg").write_text(
        wrap(256, 256, "sukulog", f'  <g id="emblem" fill="{SLATE}">\n    <path fill-rule="evenodd" d="{emblem}"/>\n  </g>'),
        encoding="utf-8",
    )

    # 2. Plate horizontal (heksagon memanjang, sukulog satu baris)
    W, H, outer, items = plate_paths()
    glyphs = "\n".join(f'      <path d="{it["d"]}"/>' for it in items)
    plate = (
        f'  <g id="plate" fill="{SLATE}">\n'
        f'    <path fill-rule="evenodd" d="{outer} {(" ".join(it["d"] for it in items))}"/>\n'
        f'  </g>'
    )
    (OUT / "sukulog-plate.svg").write_text(wrap(W, H, "sukulog", plate), encoding="utf-8")

    # 3. Simbol kecil (heksagon dengan huruf S terpotong) + versi amber untuk favicon
    symbol = symbol_path()
    (OUT / "sukulog-symbol.svg").write_text(
        wrap(256, 256, "sukulog", f'  <g id="symbol" fill="{SLATE}">\n    <path fill-rule="evenodd" d="{symbol}"/>\n  </g>'),
        encoding="utf-8",
    )
    (OUT / "sukulog-symbol-amber.svg").write_text(
        wrap(256, 256, "sukulog", f'  <g id="symbol" fill="{AMBER}">\n    <path fill-rule="evenodd" d="{symbol}"/>\n  </g>'),
        encoding="utf-8",
    )
    print("masters written to", OUT)


if __name__ == "__main__":
    main()


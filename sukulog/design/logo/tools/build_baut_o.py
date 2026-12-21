"""Master final logo sukulog - konsep C "Baut O" (wordmark + simbol mur)."""
from __future__ import annotations

import math
from pathlib import Path
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from brand_paths import rounded_polygon, round_path

OUT = Path("design/logo/final")
OUT.mkdir(parents=True, exist_ok=True)

SLATE = "#173B53"
AMBER = "#E0A23D"
FONT = TTFont("design/logo/fonts/Barlow-Bold.ttf")
CMAP = FONT.getBestCmap()
GS = FONT.getGlyphSet()
UPM = FONT["head"].unitsPerEm

SIZE, BASE, START, TRACK = 200.0, 188.0, 40.0, 1.6
NUT_R, NUT_HOLE, NUT_RR = 56.0, 25.0, 5.5
SYM_R, SYM_HOLE, SYM_RR = 96.0, 42.0, 8.0


def nut_path(cx: float, cy: float, radius: float, hole: float, rr: float) -> str:
    pts = [
        (cx + radius * math.cos(math.radians(60 * k)), cy + radius * math.sin(math.radians(60 * k)))
        for k in range(6)
    ]
    outer = rounded_polygon(pts, rr)
    h = (
        f"M{cx - hole:g} {cy:g}"
        f"A{hole:g} {hole:g} 0 1 0 {cx + hole:g} {cy:g}"
        f"A{hole:g} {hole:g} 0 1 0 {cx - hole:g} {cy:g}Z"
    )
    return outer + " " + h


def wordmark_parts():
    parts = []
    pen_x = START
    scale = SIZE / UPM
    for i, ch in enumerate("sukulog"):
        gname = CMAP[ord(ch)]
        adv = FONT["hmtx"][gname][0] * scale
        if ch == "o":
            cx = pen_x + adv / 2
            cy = BASE - 257 * scale
            d = nut_path(cx, cy, NUT_R, NUT_HOLE, NUT_RR)
            parts.append({"id": "huruf-o-baut", "d": d, "nut": True})
            pen_x += adv
        else:
            pen = SVGPathPen(GS)
            GS[gname].draw(TransformPen(pen, (scale, 0, 0, -scale, pen_x, BASE)))
            parts.append({"id": f"huruf-{ch}-{i}", "d": round_path(pen.getCommands()), "nut": False})
            pen_x += adv + TRACK
    width = round(pen_x - TRACK - START + START * 2)
    return parts, width


def svg_wrap(w: int, h: int, title: str, body: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" '
        f'role="img" aria-labelledby="title">\n  <title id="title">{title}</title>\n{body}\n</svg>\n'
    )


def main() -> None:
    parts, W = wordmark_parts()
    H = 256
    letters = [p for p in parts if not p["nut"]]
    nut = next(p for p in parts if p["nut"])

    def paths(group_id: str, fill: str, nut_fill: str | None = None) -> str:
        lines = []
        for p in letters:
            lines.append(f'    <path id="{p["id"]}" d="{p["d"]}"/>')
        if nut_fill:
            lines.append(f'  </g>\n  <g id="mur-baut" fill="{nut_fill}">')
        rule = ' fill-rule="evenodd"' if nut_fill else ' fill-rule="evenodd"'
        lines.append(f'    <path id="huruf-o-baut"{rule} d="{nut["d"]}"/>')
        return f'  <g id="{group_id}" fill="{fill}">\n' + "\n".join(lines) + "\n  </g>"

    # 1. Wordmark utama satu warna (slate)
    (OUT / "sukulog-wordmark.svg").write_text(
        svg_wrap(W, H, "sukulog", paths("wordmark", SLATE)), encoding="utf-8"
    )
    # 2. Wordmark terang + mur amber untuk latar gelap (header)
    dark = (
        f'  <g id="wordmark" fill="#FFFFFF">\n'
        + "\n".join(f'    <path id="{p["id"]}" d="{p["d"]}"/>' for p in letters)
        + '\n  </g>\n'
        + f'  <g id="mur-baut" fill="{AMBER}">\n'
        + f'    <path id="huruf-o-baut" fill-rule="evenodd" d="{nut["d"]}"/>\n'
        + '  </g>'
    )
    (OUT / "sukulog-wordmark-dark.svg").write_text(svg_wrap(W, H, "sukulog", dark), encoding="utf-8")

    # 3. Simbol mur heksagonal (aplikasi, favicon, avatar)
    sym_d = nut_path(128, 128, SYM_R, SYM_HOLE, SYM_RR)
    sym = f'  <g id="symbol" fill="{SLATE}">\n    <path fill-rule="evenodd" d="{sym_d}"/>\n  </g>'
    (OUT / "sukulog-symbol.svg").write_text(svg_wrap(256, 256, "sukulog", sym), encoding="utf-8")
    sym_amber = f'  <g id="symbol" fill="{AMBER}">\n    <path fill-rule="evenodd" d="{sym_d}"/>\n  </g>'
    (OUT / "sukulog-symbol-amber.svg").write_text(svg_wrap(256, 256, "sukulog", sym_amber), encoding="utf-8")

    # 4. Ikon aplikasi: tile slate, mur putih (aman di ukuran kecil)
    tile = (
        f'  <rect width="256" height="256" rx="58" fill="{SLATE}"/>\n'
        f'  <g transform="translate(128 128) scale(0.72) translate(-128 -128)" fill="#FFFFFF">\n'
        f'    <path fill-rule="evenodd" d="{sym_d}"/>\n  </g>'
    )
    (OUT / "sukulog-app-icon.svg").write_text(svg_wrap(256, 256, "sukulog", tile), encoding="utf-8")

    # 5. Favicon sumber (simbol ringkas, lubang sedikit lebih besar untuk 16 px)
    fav_d = nut_path(128, 128, 108, 50, 9)
    fav = f'  <path fill-rule="evenodd" d="{fav_d}"/>'
    (OUT / "sukulog-favicon-source.svg").write_text(svg_wrap(256, 256, "sukulog", fav), encoding="utf-8")

    print("masters written:", W, "x", H)


if __name__ == "__main__":
    main()

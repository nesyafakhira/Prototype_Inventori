"""Eksplorasi halus: ukuran mur, lubang, radius sudut, dan posisi pada wordmark."""
from __future__ import annotations
import math
from pathlib import Path
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from brand_paths import rounded_polygon, round_path

OUT = Path("design/logo/work/baut-o")
OUT.mkdir(parents=True, exist_ok=True)
F = TTFont("design/logo/fonts/Barlow-Bold.ttf")
CMAP = F.getBestCmap(); GS = F.getGlyphSet(); UPM = F["head"].unitsPerEm
SIZE, BASE, START, TRACK = 200.0, 188.0, 40.0, 1.6


def glyph(ch, pen_x):
    gname = CMAP[ord(ch)]
    scale = SIZE / UPM
    pen = SVGPathPen(GS)
    GS[gname].draw(TransformPen(pen, (scale, 0, 0, -scale, pen_x, BASE)))
    return round_path(pen.getCommands()), F["hmtx"][gname][0] * scale


def hex_nut(cx, cy, ore, hole, rr):
    pts = [(cx + ore * math.cos(math.radians(60*k)), cy + ore * math.sin(math.radians(60*k))) for k in range(6)]
    outer = rounded_polygon(pts, rr)
    h = f"M{cx-hole} {cy}A{hole} {hole} 0 1 0 {cx+hole} {cy}A{hole} {hole} 0 1 0 {cx-hole} {cy}Z"
    return outer + " " + h


def build(name, ore, hole, rr, cy_shift=0.0, nut_gap=0.0, size=SIZE):
    scale = size / UPM
    pen_x = START
    parts = []
    for i, ch in enumerate("sukulog"):
        gname = CMAP[ord(ch)]
        adv = F["hmtx"][gname][0] * scale
        if ch == "o":
            cx = pen_x + adv / 2
            cy = BASE - 257 * scale + cy_shift
            parts.append(("o-baut", hex_nut(cx, cy, ore, hole, rr), True))
            pen_x += adv + nut_gap * 2
        else:
            d, _ = glyph(ch, pen_x)
            parts.append((f"huruf-{ch}-{i}", d, False))
            pen_x += adv + TRACK
    width = round(pen_x - TRACK - START + START * 2)
    body = "\n".join(
        f'    <path id="{pid}"{" fill-rule=\"evenodd\"" if eo else ""} d="{d}"/>'
        for pid, d, eo in parts
    )
    svg = (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {width} 256" width="{width}" height="256" '
        f'role="img" aria-labelledby="title">\n  <title id="title">sukulog</title>\n'
        f'  <g id="wordmark" fill="#173B53">\n{body}\n  </g>\n</svg>\n'
    )
    (OUT / f"{name}.svg").write_text(svg, encoding="utf-8")
    print(name, width)


if __name__ == "__main__":
    cfgs = [
        ("v-a-57-24-5", 57, 24, 5, 0, 0),
        ("v-b-54-23-4.5", 54, 23, 4.5, 0, 0),
        ("v-c-55-24-5", 55, 24, 5, -1, 0),
        ("v-d-52-22-4.5", 52, 22, 4.5, 0, 0),
        ("v-e-56-25-5.5", 56, 25, 5.5, 0, 0),
        ("v-f-54-24-5-gap", 54, 24, 5, 0, -1.0),
        ("v-g-55-23-5", 55, 23, 5, -0.5, 0),
    ]
    for c in cfgs:
        build(*c)

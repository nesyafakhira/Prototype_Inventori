"""Iterasi cincin huruf: kendalikan R luar/dalam, skala horizontal, dan ukuran huruf."""
from __future__ import annotations
import math
from pathlib import Path
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont
from proto_warp2 import OUT, CX, CY, INK, fmt, hx

F = TTFont("design/logo/fonts/Barlow-Bold.ttf")
CMAP = F.getBestCmap(); GS = F.getGlyphSet(); UPM = F["head"].unitsPerEm; HMTX = F["hmtx"]; CAP = 700


def glyph(ch, size, ox, oy, d, sx=1.0):
    th = math.atan2(d[1], d[0])
    c, s = math.cos(th), math.sin(th)
    sc = size / UPM
    # d = (c,s), up = (s? no) -> up = (d_y, -d_x) = (s, -c)
    # font u right -> sx*sc*d ; font v up -> sc*up
    a, b = c * sc * sx, s * sc * sx
    cc, dd = s * sc, -c * sc
    pen = SVGPathPen(GS, ntos=lambda v: f"{v:.2f}".rstrip("0").rstrip("."))
    GS[CMAP[ord(ch)]].draw(TransformPen(pen, (a, b, cc, dd, ox, oy)))
    return pen.getCommands()


def basis(angle_deg, arc):
    th = math.radians(angle_deg)
    n = (math.cos(th), math.sin(th))
    d = (-n[1], n[0]) if arc == "top" else (n[1], -n[0])
    up = (d[1], -d[0])
    return n, d, up


def place(parts, text, size, angle, apothem, arc, sx=1.0, pair_gap=0.0, pair_sx=1.0):
    n, d, up = basis(angle, arc)
    scale = size / UPM
    if len(text) == 1:
        adv = HMTX[CMAP[ord(text)]][0] * scale * sx
        cx = CX + n[0] * apothem
        cy = CY + n[1] * apothem
        ox = cx - d[0] * adv / 2
        oy = cy - d[1] * adv / 2
        # ink center koreksi sederhana pakai bbox
        parts.append(glyph(text, size, ox, oy, d, sx))
    else:
        advs = [HMTX[CMAP[ord(ch)]][0] * scale * pair_sx for ch in text]
        total = sum(advs) + pair_gap * (len(text) - 1)
        cx = CX + n[0] * apothem
        cy = CY + n[1] * apothem
        cur = -total / 2
        for ch, adv in zip(text, advs):
            ox = cx + d[0] * cur
            oy = cy + d[1] * cur
            parts.append(glyph(ch, size, ox, oy, d, pair_sx))
            cur += adv + pair_gap


def build(name, R_out, R_in, sx_single, pair_sx=1.0, pair_gap=2.5, top_size=None, bottom_size=None):
    a_out = R_out * math.cos(math.radians(30))
    a_in = R_in * math.cos(math.radians(30))
    H = a_out - a_in
    size = H / (CAP / UPM)  # cap height = H
    tsize = top_size or size
    bsize = bottom_size or size
    parts = []
    # top: S(210), UK(270), U(330). baseline di a_in, top mengarah keluar -> glyph top di a_out.
    # Karena cap height = H, baseline a_in.
    place(parts, "S", tsize, 210, a_in, "top", sx=sx_single)
    place(parts, "UK", tsize, 270, a_in, "top", pair_sx=pair_sx, pair_gap=pair_gap)
    place(parts, "U", tsize, 330, a_in, "top", sx=sx_single)
    # bottom: baseline di a_out, top mengarah ke dalam (a_in). cap height = H.
    place(parts, "L", bsize, 150, a_out, "bottom", sx=sx_single)
    place(parts, "O", bsize, 90, a_out, "bottom", sx=sx_single)
    place(parts, "G", bsize, 30, a_out, "bottom", sx=sx_single)
    body = f'  <g fill="{INK}">\n' + "\n".join(f'    <path d="{x}"/>' for x in parts) + "\n  </g>"
    svg = (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256" '
        f'role="img" aria-labelledby="title">\n  <title id="title">sukulog - cincin huruf baut</title>\n{body}\n</svg>\n'
    )
    (OUT / f"{name}.svg").write_text(svg, encoding="utf-8")


if __name__ == "__main__":
    cfgs = [
        ("r2-a", 122, 48, 1.35, 1.0),
        ("r2-b", 122, 48, 1.55, 1.0),
        ("r2-c", 122, 40, 1.4, 0.96),
        ("r2-d", 122, 40, 1.6, 0.96),
        ("r2-e", 122, 58, 1.55, 1.06),
        ("r2-f", 122, 54, 1.45, 1.0),
        ("r2-g", 122, 50, 1.5, 0.94),
        ("r2-h", 122, 46, 1.65, 0.92),
    ]
    for c in cfgs:
        build(*c)
    print("ok")

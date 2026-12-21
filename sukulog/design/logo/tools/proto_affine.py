"""Varian warp affine: tiap huruf dipetakan ke pita jajar genjang di sisi heksagon (tanpa skew trapesium)."""
from __future__ import annotations
import math
from pathlib import Path
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen
from fontTools.ttLib import TTFont
from proto_warp2 import OUT, CX, CY, INK, fmt, hx, side_edges

F = TTFont("design/logo/fonts/Barlow-Bold.ttf")
CMAP = F.getBestCmap(); GS = F.getGlyphSet()


def bounds(ch):
    p = BoundsPen(GS); GS[CMAP[ord(ch)]].draw(p); return p.bounds


def affine_letter(ch, edges_outer, top_out, u0, u1, h):
    """Petakan glyph ke jajar genjang: sepanjang tepi luar (u0..u1), tinggi h ke arah dalam."""
    a0, a1 = edges_outer
    # arah luar edge d dan normal ke dalam
    dx, dy = a1[0] - a0[0], a1[1] - a0[1]
    L = math.hypot(dx, dy)
    ux, uy = dx / L, dy / L
    # normal tegak lurus mengarah ke pusat
    nx, ny = -uy, ux
    mid = ((a0[0] + a1[0]) / 2, (a0[1] + a1[1]) / 2)
    if (CX - mid[0]) * nx + (CY - mid[1]) * ny < 0:
        nx, ny = -nx, -ny
    xmin, ymin, xmax, ymax = bounds(ch)
    gw, gh = xmax - xmin, ymax - ymin
    # lebar target pada tepi luar
    W = L * (u1 - u0)
    ox = a0[0] + ux * L * u0
    oy = a0[1] + uy * L * u0
    # font (u,v): u->sepanjang edge, v->menuju luar atau dalam tergantung top_out
    # Glyph bottom (v=0) dan top(v=1).
    # top_out True (baris atas): glyph top (v=ymax) di tepi luar (offset 0), bottom di offset h ke dalam.
    # Maka posisi normal = h * (1 - vn) dimana vn=(v-ymin)/gh (top_out) ; top_out False: normal = h * vn.
    s = 1 / F["head"].unitsPerEm
    a = (W / gw) * ux
    b = (W / gw) * uy
    # koefisien untuk arah normal glyph (v increasing)
    if top_out:
        sign = -1
    else:
        sign = 1
    c = sign * (h / gh) * nx
    d = sign * (h / gh) * ny
    # origin mapping: at glyph point (xmin, ymin) -> outer pos + normal offset
    # normal offset for glyph bottom (ymin): top_out ? h : 0
    off0 = h if top_out else 0.0
    e = ox - a * xmin - c * ymin + nx * off0
    f = oy - b * xmin - d * ymin + ny * off0
    pen = SVGPathPen(GS, ntos=lambda v: f"{v:.2f}".rstrip("0").rstrip("."))
    GS[CMAP[ord(ch)]].draw(TransformPen(pen, (a, b, c, d, e, f)))
    return pen.getCommands()


def build(R_out=120.0, H=62.0, gap=0.024, over=0.03, font_name="bold"):
    global F, CMAP, GS
    F = TTFont(f"design/logo/fonts/Barlow-{font_name}.ttf"); CMAP = F.getBestCmap(); GS = F.getGlyphSet()
    parts = []
    def side(chars, deg0, deg1, top_out):
        a0, a1 = hx(R_out, deg0), hx(R_out, deg1)
        ow0, ow1, _, _ = side_edges(R_out, 0, deg0, deg1)
        # outer edge a0->a1 maybe reading direction; for bottom sides deg0>deg1? Our side_edges order passed.
        if len(chars) == 1:
            parts.append(affine_letter(chars, (ow0, ow1), top_out, -over, 1 + over, H))
        else:
            bws = [bounds(c)[2] - bounds(c)[0] for c in chars]
            total = sum(bws)
            usable = 1 + 2 * over - gap * (len(chars) - 1)
            cur = -over
            for ch, bw in zip(chars, bws):
                span = usable * bw / total
                parts.append(affine_letter(ch, (ow0, ow1), top_out, cur, cur + span, H))
                cur += span + gap
    side("S", 180, 240, True)
    side("UK", 240, 300, True)
    side("U", 300, 360, True)
    side("L", 180, 120, False)
    side("O", 120, 60, False)
    side("G", 60, 0, False)
    body = f'  <g fill="{INK}">\n' + "\n".join(f'    <path d="{d}"/>' for d in parts) + "\n  </g>"
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256" '
        f'role="img" aria-labelledby="title">\n  <title id="title">sukulog - tulisan membentuk baut</title>\n{body}\n</svg>\n'
    )


if __name__ == "__main__":
    cfgs = [("aff-bold-120-62", 120, 62, "Bold"), ("aff-semi-120-62", 120, 62, "SemiBold"),
            ("aff-bold-120-72", 120, 72, "Bold"), ("aff-semi-122-70", 122, 70, "SemiBold")]
    for name, ro, h, fn in cfgs:
        (OUT / f"{name}.svg").write_text(build(ro, h, font_name=fn), encoding="utf-8")
    print("ok")

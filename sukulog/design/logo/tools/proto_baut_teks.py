"""Path dan helper untuk eksperimen calligram sukulog membentuk baut."""
from __future__ import annotations

import math
from pathlib import Path

from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

FONT = TTFont("design/logo/fonts/Barlow-Bold.ttf")
CMAP = FONT.getBestCmap()
GS = FONT.getGlyphSet()
UPM = FONT["head"].unitsPerEm
HMTX = FONT["hmtx"]
CAP = getattr(FONT["OS/2"], "sCapHeight", 0) or 700

OUT = Path("design/logo/work/teks-baut")
OUT.mkdir(parents=True, exist_ok=True)
INK = "#111111"


def wrap(w: int, h: int, title: str, body: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" '
        f'role="img" aria-labelledby="title">\n  <title id="title">{title}</title>\n{body}\n</svg>\n'
    )


def glyph_path(ch: str, size: float, ox: float, oy: float, d: tuple[float, float], up: tuple[float, float] | None = None) -> str:
    """Gambar glyph dengan sumbu-x lokal searah d dan sumbu-y lokal searah up (dunia layar)."""
    if up is None:
        dx, dy = d
        up = (dy, -dx)
    s = size / UPM
    dx, dy = d
    ux, uy = up
    # font (u,v) -> screen = origin + u*s*d + v*s*up
    pen = SVGPathPen(GS, ntos=lambda v: f"{v:.2f}".rstrip("0").rstrip("."))
    tp = TransformPen(pen, (dx * s, dy * s, ux * s, uy * s, ox, oy))
    GS[CMAP[ord(ch)]].draw(tp)
    return pen.getCommands()


def side_basis(angle_deg: float, arc: str):
    th = math.radians(angle_deg)
    n = (math.cos(th), math.sin(th))  # radial keluar (layar y ke bawah)
    if arc == "top":
        d = (-n[1], n[0])
    elif arc == "bottom":
        d = (n[1], -n[0])
    elif arc == "cw":
        d = (n[1], -n[0])
    else:
        d = (-n[1], n[0])
    # up = rotasi -90 layar dari d
    up = (d[1], -d[0])
    return n, d, up


def place_side(parts, text: str, size: float, angle_deg: float, apothem_base: float, arc: str,
               tracking: float = 0.0, spread_pair: float | None = None):
    n, d, up = side_basis(angle_deg, arc)
    scale = size / UPM
    advs = [HMTX[CMAP[ord(ch)]][0] * scale for ch in text]
    if spread_pair is not None and len(text) == 2:
        gap = spread_pair
    else:
        gap = tracking * scale
    total = sum(advs) + gap * (len(text) - 1)
    cx = 128 + n[0] * apothem_base
    cy = 128 + n[1] * apothem_base
    cursor = -total / 2
    for ch, adv in zip(text, advs):
        ox = cx + d[0] * cursor
        oy = cy + d[1] * cursor
        parts.append(glyph_path(ch, size, ox, oy, d, up))
        cursor += adv + gap


def hex_ring_upper(size: float, tracking: float = 0.0, spread_top_pair: float = 4.0,
                   R_out: float = 116.0, label: str = "", upper: bool = True):
    W = H = 256
    a_out = R_out * math.cos(math.radians(30))
    cap_h = CAP * size / UPM
    a_in = max(24.0, a_out - cap_h)
    parts = []
    if upper:
        place_side(parts, "S", size, 210, a_in, "top")
        place_side(parts, "UK", size, 270, a_in, "top", spread_pair=spread_top_pair)
        place_side(parts, "U", size, 330, a_in, "top")
        for ch, ang in (("L", 150), ("O", 90), ("G", 30)):
            place_side(parts, ch, size, ang, a_out, "bottom")
    else:
        # coba lowercase nanti
        pass
    body = f'  <g fill="{INK}">\n' + "\n".join(f'    <path d="{d}"/>' for d in parts) + "\n  </g>"
    return wrap(W, H, f"sukulog - teks membentuk baut ({label or size})", body)


if __name__ == "__main__":
    for size in (54, 60, 66, 72):
        svg = hex_ring_upper(size, spread_top_pair=3.0)
        (OUT / f"ring-upper-{size}.svg").write_text(svg, encoding="utf-8")
    print("done")

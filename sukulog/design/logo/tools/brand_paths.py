"""Path bersama: wordmark sukulog, teks outline, dan simbol baut heksagonal."""
from __future__ import annotations

import math
import re
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen

FONT_PATH = "design/logo/fonts/Barlow-Bold.ttf"
WORD = "sukulog"
_FONT = None


def font() -> TTFont:
    global _FONT
    if _FONT is None:
        _FONT = TTFont(FONT_PATH)
    return _FONT


def round_path(d: str) -> str:
    return re.sub(r"-?\d+(?:\.\d+)?", lambda m: f"{round(float(m.group()), 1):g}", d)


def rounded_polygon(points: list[tuple[float, float]], rr: float) -> str:
    """Poligon membulat: setiap sudut dipotong rr lalu disambung kurva kuadratik."""
    cmds = []
    n = len(points)
    for i, (x, y) in enumerate(points):
        px, py = points[(i - 1) % n]
        nx, ny = points[(i + 1) % n]
        v1 = (px - x, py - y)
        v2 = (nx - x, ny - y)
        l1 = math.hypot(*v1)
        l2 = math.hypot(*v2)
        ax, ay = x + v1[0] / l1 * rr, y + v1[1] / l1 * rr
        bx, by = x + v2[0] / l2 * rr, y + v2[1] / l2 * rr
        cmds.append(("M" if i == 0 else "L") + f"{ax:.1f} {ay:.1f}")
        cmds.append(f"Q{x:.1f} {y:.1f} {bx:.1f} {by:.1f}")
    cmds.append("Z")
    return "".join(cmds)


def hexagon(cx: float, cy: float, radius: float, rr: float, pointy_top: bool = False) -> str:
    start = -90 if pointy_top else 0
    pts = [
        (cx + radius * math.cos(math.radians(start + 60 * k)), cy + radius * math.sin(math.radians(start + 60 * k)))
        for k in range(6)
    ]
    return rounded_polygon(pts, rr)


def nut_path(cx: float, cy: float, radius: float = 57.0, hole: float = 24.0, rr: float = 5.0) -> str:
    """Heksagon pointy-top dengan sudut membulat dan lubang lingkaran."""
    outer = hexagon(cx, cy, radius, rr, pointy_top=True)
    hole_path = (
        f"M{cx - hole:.1f} {cy:.1f}"
        f"A{hole:.1f} {hole:.1f} 0 1 0 {cx + hole:.1f} {cy:.1f}"
        f"A{hole:.1f} {hole:.1f} 0 1 0 {cx - hole:.1f} {cy:.1f}Z"
    )
    return outer + " " + hole_path


def text_paths(text: str, size: float, baseline: float, start_x: float, tracking: float = 0.0):
    """Kembalikan (daftar dict {id, d}, lebar total)."""
    f = font()
    cmap = f.getBestCmap()
    gs = f.getGlyphSet()
    scale = size / f["head"].unitsPerEm
    pen_x = start_x
    items = []
    for i, ch in enumerate(text):
        gname = cmap[ord(ch)]
        pen = SVGPathPen(gs)
        tp = TransformPen(pen, (scale, 0, 0, -scale, pen_x, baseline))
        gs[gname].draw(tp)
        items.append({"id": f"huruf-{ch}-{i}", "d": round_path(pen.getCommands()), "advance": f["hmtx"][gname][0] * scale})
        pen_x += f["hmtx"][gname][0] * scale + tracking
    return items, pen_x - tracking - start_x


def text_width(text: str, size: float, tracking: float = 0.0) -> float:
    f = font()
    cmap = f.getBestCmap()
    scale = size / f["head"].unitsPerEm
    return sum(f["hmtx"][cmap[ord(ch)]][0] * scale for ch in text) + tracking * (len(text) - 1)


def wordmark_paths(size: float, baseline: float, start_x: float, tracking: float = 1.6, nut: bool = True):
    """Wordmark 'sukulog' dengan o opsional berupa mur baut."""
    f = font()
    cmap = f.getBestCmap()
    scale = size / f["head"].unitsPerEm
    pen_x = start_x
    items = []
    for i, ch in enumerate(WORD):
        gname = cmap[ord(ch)]
        if ch == "o" and nut:
            cx = pen_x + (39 + 518) / 2 * scale
            cy = baseline - (522 - 8) / 2 * scale
            items.append({
                "id": "o-baut",
                "d": nut_path(cx, cy, 57 * scale / 0.2, 24 * scale / 0.2, 5 * scale / 0.2),
                "evenodd": True,
            })
        else:
            sub, _ = text_paths(ch, size, baseline, pen_x, 0.0)
            items.append({"id": f"huruf-{ch}-{i}", "d": sub[0]["d"], "evenodd": False})
        pen_x += f["hmtx"][gname][0] * scale + tracking
    return items, pen_x - tracking - start_x

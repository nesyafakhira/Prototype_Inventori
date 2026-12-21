"""Iterasi C: baut heksagon berisi tulisan sukulog (versi halus)."""
from __future__ import annotations

from pathlib import Path
from brand_paths import hexagon, rounded_polygon, text_paths, text_width

OUT = Path("design/logo/work")
INK = "#111111"


def wrap(w: int, h: int, title: str, body: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" '
        f'role="img" aria-labelledby="title">\n  <title id="title">{title}</title>\n{body}\n</svg>\n'
    )


def stacked_v2() -> None:
    W = H = 256
    cx = cy = 128
    R, rr = 112, 16
    outer = hexagon(cx, cy, R, rr, pointy_top=False)
    size, tracking = 62.0, 1.2
    b1, b2 = 116.0, 175.0
    glyphs = []
    for line, base in (("suku", b1), ("log", b2)):
        w = text_width(line, size, tracking)
        items, _ = text_paths(line, size, base, cx - w / 2, tracking)
        glyphs.extend(it["d"] for it in items)
    d = outer + " " + " ".join(glyphs)
    (OUT / "c-hex-stacked-v2.svg").write_text(
        wrap(W, H, "sukulog — baut heksagon dengan tulisan sukulog", f'  <path fill="{INK}" fill-rule="evenodd" d="{d}"/>'),
        encoding="utf-8",
    )


def elongated_v2() -> None:
    W, H = 720, 256
    cx, cy = 360, 128
    top, bottom = 38, 218
    left, right = 22, 698
    inset = 86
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
    baseline = cy + 0.255 * size
    items, _ = text_paths("sukulog", size, baseline, cx - w / 2, tracking)
    d = outer + " " + " ".join(it["d"] for it in items)
    (OUT / "c-hex-elongated-v2.svg").write_text(
        wrap(W, H, "sukulog — pelat heksagon memanjang dengan tulisan sukulog", f'  <path fill="{INK}" fill-rule="evenodd" d="{d}"/>'),
        encoding="utf-8",
    )


if __name__ == "__main__":
    stacked_v2()
    elongated_v2()

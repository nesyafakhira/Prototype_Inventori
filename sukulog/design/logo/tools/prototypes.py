"""Prototipe ulang konsep C: heksagon baut berisi tulisan sukulog."""
from __future__ import annotations

from pathlib import Path
from brand_paths import hexagon, rounded_polygon, text_paths, text_width, wordmark_paths, font

OUT = Path("design/logo/work")
INK = "#111111"


def one_color_svg(width: int, height: int, title: str, body: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {width} {height}" width="{width}" height="{height}" '
        f'role="img" aria-labelledby="title">\n  <title id="title">{title}</title>\n{body}\n</svg>\n'
    )


def stacked_emblem_solid() -> None:
    W = H = 256
    cx = cy = 128
    R = 112
    rr = 16
    outer = hexagon(cx, cy, R, rr, pointy_top=False)
    size = 58.0
    tracking = 1.2
    lines = ["suku", "log"]
    # baseline lines: cari posisi vertikal seimbang
    b1 = 121.0
    b2 = 176.0
    glyph_d = []
    for line, base in zip(lines, [b1, b2]):
        w = text_width(line, size, tracking)
        items, _ = text_paths(line, size, base, cx - w / 2, tracking)
        glyph_d.extend(it["d"] for it in items)
    d = outer + " " + " ".join(glyph_d)
    body = f'  <path fill="{INK}" fill-rule="evenodd" d="{d}"/>'
    (OUT / "e-solid-stacked.svg").write_text(one_color_svg(W, H, "sukulog concept E — Baut berisi sukulog (solid)", body), encoding="utf-8")


def stacked_emblem_outline() -> None:
    W = H = 256
    cx = cy = 128
    R = 112
    rr = 16
    outer = hexagon(cx, cy, R, rr, pointy_top=False)
    inner = hexagon(cx, cy, R - 18, rr - 4, pointy_top=False)
    size = 54.0
    tracking = 1.2
    items1, _ = text_paths("suku", size, 120.0, cx - text_width("suku", size, tracking) / 2, tracking)
    items2, _ = text_paths("log", size, 172.0, cx - text_width("log", size, tracking) / 2, tracking)
    glyphs = "\n".join(f'    <path d="{it["d"]}"/>' for it in items1 + items2)
    body = (
        f'  <path fill="{INK}" fill-rule="evenodd" d="{outer} {inner}"/>\n'
        f'  <g fill="{INK}" id="wordmark">\n{glyphs}\n  </g>'
    )
    (OUT / "e-outline-stacked.svg").write_text(one_color_svg(W, H, "sukulog concept E — Baut berisi sukulog (outline)", body), encoding="utf-8")


def single_elongated() -> None:
    W, H = 720, 256
    cx, cy = 360, 128
    # heksagon pipih memanjang (flat-top) selebar kanvas
    left, right = 24, 696
    top, bottom = 44, 212
    inset = 74
    pts = [(left, cy), (left + inset, top), (right - inset, top), (right, cy), (right - inset, bottom), (left + inset, bottom)]
    outer = rounded_polygon(pts, 20)
    size = 132.0
    tracking = 2.2
    w = text_width("sukulog", size, tracking)
    items, _ = text_paths("sukulog", size, cy + 0.36 * size, cx - w / 2, tracking)
    d = outer + " " + " ".join(it["d"] for it in items)
    body = f'  <path fill="{INK}" fill-rule="evenodd" d="{d}"/>'
    (OUT / "e-elongated.svg").write_text(one_color_svg(W, H, "sukulog concept E — Baut memanjang berisi sukulog", body), encoding="utf-8")


def small_s() -> None:
    W = H = 256
    cx = cy = 128
    outer = hexagon(cx, cy, 112, 18, pointy_top=False)
    size = 150.0
    items, _ = text_paths("S", size, cy + 0.355 * size, cx - text_width("S", size) / 2, 0.0)
    d = outer + " " + " ".join(it["d"] for it in items)
    body = f'  <path fill="{INK}" fill-rule="evenodd" d="{d}"/>'
    (OUT / "e-small-s.svg").write_text(one_color_svg(W, H, "sukulog small cut — heksagon S", body), encoding="utf-8")


if __name__ == "__main__":
    stacked_emblem_solid()
    stacked_emblem_outline()
    single_elongated()
    small_s()

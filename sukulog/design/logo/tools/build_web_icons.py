"""Favicon bertile slate + mur amber untuk logo sukulog (aman di tab terang/gelap)."""
from __future__ import annotations
import sys
from pathlib import Path

SKILL = Path(r"C:\Users\Ario\AppData\Local\Temp\skills-use-wfeoWE\logo-design\scripts")
sys.path.insert(0, str(SKILL))
import render_png  # noqa: E402
from brand_paths import rounded_polygon  # noqa: E402
import math

OUT = Path("design/logo/final/web")
OUT.mkdir(parents=True, exist_ok=True)
SLATE = "#173B53"
AMBER = "#E0A23D"


def nut_path(cx, cy, radius, hole, rr):
    pts = [(cx + radius * math.cos(math.radians(60 * k)), cy + radius * math.sin(math.radians(60 * k))) for k in range(6)]
    outer = rounded_polygon(pts, rr)
    h = (
        f"M{cx - hole:g} {cy:g}A{hole:g} {hole:g} 0 1 0 {cx + hole:g} {cy:g}"
        f"A{hole:g} {hole:g} 0 1 0 {cx - hole:g} {cy:g}Z"
    )
    return outer + " " + h


def svg(tile_radius: int, scale: float) -> str:
    d = nut_path(128, 128, 100, 45, 8.5)
    tx = 128 * (1 - scale)
    body = f'  <rect width="256" height="256" rx="{tile_radius}" fill="{SLATE}"/>\n'
    body += f'  <g transform="translate({tx:.2f} {tx:.2f}) scale({scale})" fill="{AMBER}">\n'
    body += f'    <path fill-rule="evenodd" d="{d}"/>\n  </g>'
    return (
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256" '
        'role="img" aria-labelledby="title">\n  <title id="title">sukulog</title>\n' + body + "\n</svg>\n"
    )


def main() -> None:
    rounded = svg(56, 0.7)
    (OUT / "favicon.svg").write_text(rounded, encoding="utf-8")
    tmp = OUT / "_favicon-tile.svg"
    tmp.write_text(rounded, encoding="utf-8")
    for size in (16, 32, 48):
        render_png.render(str(tmp), str(OUT / f"favicon-{size}.png"), size, size)
    render_png.write_ico([str(OUT / f"favicon-{s}.png") for s in (16, 32, 48)], str(OUT / "favicon.ico"))
    tmp.unlink()
    # apple-touch & icon PWA: tile penuh (OS yang membulatkan sudut)
    full = svg(0, 0.62)
    tmp.write_text(full, encoding="utf-8")
    for name, size in (("apple-touch-icon.png", 180), ("icon-192.png", 192), ("icon-512.png", 512)):
        render_png.render(str(tmp), str(OUT / name), size, size)
    tmp.unlink()
    # maskable: 50% agar masuk safe zone 80%
    mask = svg(0, 0.5)
    tmp.write_text(mask, encoding="utf-8")
    render_png.render(str(tmp), str(OUT / "maskable-512.png"), 512, 512)
    tmp.unlink()
    manifest = {
        "name": "sukulog - Sistem Informasi Inventori Gudang",
        "short_name": "sukulog",
        "lang": "id",
        "start_url": ".",
        "display": "standalone",
        "background_color": SLATE,
        "theme_color": "#13232f",
        "icons": [
            {"src": "icon-192.png", "sizes": "192x192", "type": "image/png"},
            {"src": "icon-512.png", "sizes": "512x512", "type": "image/png"},
            {"src": "maskable-512.png", "sizes": "512x512", "type": "image/png", "purpose": "maskable"},
        ],
    }
    import json
    (OUT / "site.webmanifest").write_text(json.dumps(manifest, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    (OUT / "head-snippet.html").write_text(
        '<link rel="icon" href="/favicon.ico" sizes="48x48">\n'
        '<link rel="icon" href="/favicon.svg" type="image/svg+xml">\n'
        '<link rel="apple-touch-icon" href="/apple-touch-icon.png">\n'
        '<link rel="manifest" href="/site.webmanifest">\n'
        '<meta name="theme-color" content="#13232f">\n',
        encoding="utf-8",
    )
    print("ok")


if __name__ == "__main__":
    main()

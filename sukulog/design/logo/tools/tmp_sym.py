from pathlib import Path
from brand_paths import rounded_polygon
import math
OUT = Path("design/logo/work/baut-o")
def nut(cx, cy, R, hole, rr):
    pts = [(cx + R*math.cos(math.radians(60*k)), cy + R*math.sin(math.radians(60*k))) for k in range(6)]
    outer = rounded_polygon(pts, rr)
    h = f"M{cx-hole} {cy}A{hole} {hole} 0 1 0 {cx+hole} {cy}A{hole} {hole} 0 1 0 {cx-hole} {cy}Z"
    return outer + " " + h
def sym(name, R, hole, rr, fill="#173B53", tile=None, fg=None):
    d = nut(128,128,R,hole,rr)
    if tile:
        body = f'<rect width="256" height="256" rx="56" fill="{tile}"/>\n  <path fill="{fg}" fill-rule="evenodd" d="{d}"/>'
    else:
        body = f'<path fill="{fill}" fill-rule="evenodd" d="{d}"/>'
    (OUT / f"{name}.svg").write_text(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256" role="img" aria-labelledby="title">\n<title id="title">sukulog</title>\n{body}\n</svg>\n', encoding="utf-8")
sym("sym-96-42-8", 96, 42, 8)
sym("sym-100-45-8", 100, 45, 8)
sym("sym-96-44-8", 96, 44, 8)
sym("sym-tile-white", 92, 40, 8, tile="#173B53", fg="#ffffff")
sym("sym-tile-amber", 92, 40, 8, tile="#173B53", fg="#E0A23D")

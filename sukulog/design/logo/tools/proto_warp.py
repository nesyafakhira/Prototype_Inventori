"""Eksperimen: SUKULOG di-warp mengisi cincin heksagon (huruf = dinding baut)."""
from __future__ import annotations

import math
from pathlib import Path

from fontTools.pens.recordingPen import DecomposingRecordingPen
from fontTools.pens.boundsPen import BoundsPen
from fontTools.ttLib import TTFont

FONT = TTFont("design/logo/fonts/Barlow-Bold.ttf")
CMAP = FONT.getBestCmap()
GS = FONT.getGlyphSet()
UPM = FONT["head"].unitsPerEm
HMTX = FONT["hmtx"]

OUT = Path("design/logo/work/teks-baut")
OUT.mkdir(parents=True, exist_ok=True)
INK = "#111111"
CX, CY = 128.0, 128.0


def wrap_svg(w: int, h: int, title: str, body: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" '
        f'role="img" aria-labelledby="title">\n  <title id="title">{title}</title>\n{body}\n</svg>\n'
    )


def fmt(v: float) -> str:
    s = f"{v:.2f}".rstrip("0").rstrip(".")
    return "0" if s in ("-0", "") else s


def lerp(a, b, t):
    return (a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t)


def hx(r: float, deg: float):
    th = math.radians(deg)
    return (CX + r * math.cos(th), CY + r * math.sin(th))


def side_edges(R_out: float, R_in: float, deg0: float, deg1: float):
    """Kembalikan (outer0, outer1, inner0, inner1) untuk sisi dari vertex deg0 ke deg1."""
    return hx(R_out, deg0), hx(R_out, deg1), hx(R_in, deg0), hx(R_in, deg1)


def glyph_bounds(ch: str):
    pen = BoundsPen(GS)
    GS[CMAP[ord(ch)]].draw(pen)
    return pen.bounds or (0, 0, 0, 0)


def warp_glyph(ch: str, edges, u0: float, u1: float, top_out: bool) -> str:
    """Petakan glyph ke trapesium sisi antara u0..u1 pada cincin."""
    o0, o1, i0, i1 = edges
    xmin, ymin, xmax, ymax = glyph_bounds(ch)
    w = max(xmax - xmin, 1)
    h = max(ymax - ymin, 1)

    def P(pt):
        u = u0 + (u1 - u0) * ((pt[0] - xmin) / w)
        v = (pt[1] - ymin) / h  # 0 bawah glyph, 1 atas glyph
        op = lerp(o0, o1, u)
        ip = lerp(i0, i1, u)
        return lerp(ip, op, v) if top_out else lerp(op, ip, v)

    rec = DecomposingRecordingPen(GS)
    GS[CMAP[ord(ch)]].draw(rec)
    cmds: list[str] = []
    cur = None
    for op, args in rec.value:
        if op == "moveTo":
            p = P(args[0]); cur = p
            cmds.append(f"M{fmt(p[0])} {fmt(p[1])}")
        elif op == "lineTo":
            p = P(args[0]); cur = p
            cmds.append(f"L{fmt(p[0])} {fmt(p[1])}")
        elif op == "curveTo":
            pts = [P(a) for a in args]
            cmds.append("C" + " ".join(f"{fmt(x)} {fmt(y)}" for x, y in pts))
            cur = pts[-1]
        elif op == "qCurveTo":
            # TrueType quadratic; handle implied on-curve points
            pts = [P(a) if a is not None else None for a in args]
            offs = pts[:-1]
            final = pts[-1]
            if final is None:
                # closed contour of all off-curves: not expected in Barlow TTF
                raise ValueError("all-offcurve contour unsupported")
            for i, off in enumerate(offs):
                if i < len(offs) - 1:
                    nxt = offs[i + 1]
                    on = ((off[0] + nxt[0]) / 2, (off[1] + nxt[1]) / 2)
                else:
                    on = final
                cmds.append(f"Q{fmt(off[0])} {fmt(off[1])} {fmt(on[0])} {fmt(on[1])}")
                cur = on
        elif op == "closePath":
            cmds.append("Z")
        elif op == "endPath":
            pass
        else:
            raise ValueError(f"unknown op {op}")
    return "".join(cmds)


def fill_side(parts, chars: str, edges, top_out: bool, gap: float = 0.0, inset_ends: float = 0.0):
    """Bagi lebar sisi (parameter u 0..1) proporsional lebar ink/advance tiap huruf."""
    # gunakan lebar bbox ink masing-masing huruf + gap antar huruf + inset sudut
    widths = []
    for ch in chars:
        b = glyph_bounds(ch)
        widths.append(max(b[2] - b[0], 1))
    total_w = sum(widths) + gap * (len(chars) - 1)
    usable = 1.0 - 2 * inset_ends
    cursor = inset_ends
    for ch, bw in zip(chars, widths):
        span = usable * bw / total_w
        parts.append(warp_glyph(ch, edges, cursor, cursor + span, top_out))
        cursor += span + usable * gap / total_w


def build(R_out=120.0, R_in=58.0, gap=0.035, inset=0.0):
    parts = []
    # Atas: S di sisi kiri-atas, UK di sisi atas, U di kanan-atas (dibaca kiri->kanan)
    fill_side(parts, "S", side_edges(R_out, R_in, 180, 240), top_out=True, gap=gap, inset_ends=inset)
    fill_side(parts, "UK", side_edges(R_out, R_in, 240, 300), top_out=True, gap=gap, inset_ends=inset)
    fill_side(parts, "U", side_edges(R_out, R_in, 300, 360), top_out=True, gap=gap, inset_ends=inset)
    # Bawah: L di kiri-bawah, O di bawah, G di kanan-bawah (dibaca kiri->kanan, tegak; puncak huruf ke arah lubang)
    fill_side(parts, "L", side_edges(R_out, R_in, 180, 120), top_out=False, gap=gap, inset_ends=inset)
    fill_side(parts, "O", side_edges(R_out, R_in, 120, 60), top_out=False, gap=gap, inset_ends=inset)
    fill_side(parts, "G", side_edges(R_out, R_in, 60, 0), top_out=False, gap=gap, inset_ends=inset)
    body = f'  <g fill="{INK}">\n' + "\n".join(f'    <path d="{d}"/>' for d in parts) + "\n  </g>"
    return wrap_svg(256, 256, "sukulog - tulisan membentuk baut", body)


if __name__ == "__main__":
    combos = [(120, 58, 0.035), (120, 66, 0.035), (120, 48, 0.035), (122, 60, 0.05), (122, 72, 0.04)]
    for i, (ro, ri, gap) in enumerate(combos):
        (OUT / f"warp-{i}-{ro}-{ri}.svg").write_text(build(ro, ri, gap), encoding="utf-8")
    print("done")

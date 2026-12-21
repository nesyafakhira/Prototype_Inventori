"""Iterasi baut-baca: warp cincin heksagon dengan berat font & overlap sudut."""
from __future__ import annotations
import math
from pathlib import Path
from fontTools.pens.recordingPen import DecomposingRecordingPen
from fontTools.pens.boundsPen import BoundsPen
from fontTools.ttLib import TTFont

OUT = Path("design/logo/work/teks-baut")
CX = CY = 128.0
INK = "#111111"


def load(font_path):
    f = TTFont(font_path)
    return f, f.getBestCmap(), f.getGlyphSet(), f["head"].unitsPerEm


def fmt(v):
    s = f"{v:.2f}".rstrip("0").rstrip(".")
    return "0" if s in ("-0", "") else s


def lerp(a, b, t):
    return (a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t)


def hx(r, deg):
    th = math.radians(deg)
    return (CX + r * math.cos(th), CY + r * math.sin(th))


def side_edges(R_out, R_in, deg0, deg1):
    return hx(R_out, deg0), hx(R_out, deg1), hx(R_in, deg0), hx(R_in, deg1)


class Warper:
    def __init__(self, font_path):
        self.f, self.cmap, self.gs, self.upm = load(font_path)

    def bounds(self, ch):
        pen = BoundsPen(self.gs)
        self.gs[self.cmap[ord(ch)]].draw(pen)
        return pen.bounds or (0, 0, 0, 0)

    def warp(self, ch, edges, u0, u1, top_out):
        o0, o1, i0, i1 = edges
        xmin, ymin, xmax, ymax = self.bounds(ch)
        w = max(xmax - xmin, 1)
        h = max(ymax - ymin, 1)

        def P(pt):
            u = u0 + (u1 - u0) * ((pt[0] - xmin) / w)
            v = (pt[1] - ymin) / h
            op = lerp(o0, o1, u)
            ip = lerp(i0, i1, u)
            return lerp(ip, op, v) if top_out else lerp(op, ip, v)

        rec = DecomposingRecordingPen(self.gs)
        self.gs[self.cmap[ord(ch)]].draw(rec)
        cmds = []
        for op, args in rec.value:
            if op == "moveTo":
                p = P(args[0]); cmds.append(f"M{fmt(p[0])} {fmt(p[1])}")
            elif op == "lineTo":
                p = P(args[0]); cmds.append(f"L{fmt(p[0])} {fmt(p[1])}")
            elif op == "curveTo":
                pts = [P(a) for a in args]
                cmds.append("C" + " ".join(f"{fmt(x)} {fmt(y)}" for x, y in pts))
            elif op == "qCurveTo":
                pts = [P(a) for a in args]
                offs, final = pts[:-1], pts[-1]
                for i, off in enumerate(offs):
                    if i < len(offs) - 1:
                        nxt = offs[i + 1]
                        on = ((off[0] + nxt[0]) / 2, (off[1] + nxt[1]) / 2)
                    else:
                        on = final
                    cmds.append(f"Q{fmt(off[0])} {fmt(off[1])} {fmt(on[0])} {fmt(on[1])}")
            elif op == "closePath":
                cmds.append("Z")
        return "".join(cmds)

    def side(self, chars, edges, top_out, gap=0.02, over=0.0):
        parts = []
        widths = [max(self.bounds(ch)[2] - self.bounds(ch)[0], 1) for ch in chars]
        if len(chars) == 1:
            parts.append(self.warp(chars, edges, -over, 1 + over, top_out))
            return parts
        total = sum(widths)
        usable = 1 + 2 * over - gap * (len(chars) - 1)
        cursor = -over
        for ch, bw in zip(chars, widths):
            span = usable * bw / total
            parts.append(self.warp(ch, edges, cursor, cursor + span, top_out))
            cursor += span + gap
        return parts


def build(font_path, R_out=120.0, R_in=56.0, gap=0.022, over=0.035):
    w = Warper(font_path)
    parts = []
    # top row: S (upper-left), UK (top), U (upper-right)
    parts += w.side("S", side_edges(R_out, R_in, 180, 240), True, gap, over)
    parts += w.side("UK", side_edges(R_out, R_in, 240, 300), True, gap, over)
    parts += w.side("U", side_edges(R_out, R_in, 300, 360), True, gap, over)
    # bottom row: L, O, G (upright, tops toward hole)
    parts += w.side("L", side_edges(R_out, R_in, 180, 120), False, gap, over)
    parts += w.side("O", side_edges(R_out, R_in, 120, 60), False, gap, over)
    parts += w.side("G", side_edges(R_out, R_in, 60, 0), False, gap, over)
    body = f'  <g fill="{INK}">\n' + "\n".join(f'    <path d="{d}"/>' for d in parts) + "\n  </g>"
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256" '
        f'role="img" aria-labelledby="title">\n  <title id="title">sukulog - tulisan membentuk baut</title>\n{body}\n</svg>\n'
    )


if __name__ == "__main__":
    cfgs = [
        ("bold-120-56-o35", "design/logo/fonts/Barlow-Bold.ttf", 120, 56, 0.022, 0.035),
        ("semi-120-56-o35", "design/logo/fonts/Barlow-SemiBold.ttf", 120, 56, 0.022, 0.035),
        ("med-120-56-o35", "design/logo/fonts/Barlow-Medium.ttf", 120, 56, 0.022, 0.035),
        ("semi-122-50-o50", "design/logo/fonts/Barlow-SemiBold.ttf", 122, 50, 0.028, 0.05),
        ("bold-122-50-o50", "design/logo/fonts/Barlow-Bold.ttf", 122, 50, 0.028, 0.05),
        ("semi-120-62-o50", "design/logo/fonts/Barlow-SemiBold.ttf", 120, 62, 0.028, 0.05),
    ]
    for name, fp, ro, ri, gap, over in cfgs:
        (OUT / f"w2-{name}.svg").write_text(build(fp, ro, ri, gap, over), encoding="utf-8")
    print("ok")

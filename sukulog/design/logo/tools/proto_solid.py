"""Eksperimen: dua baris SUKU / LOG mengisi penuh bidang heksagon (baut pejal)."""
from proto_warp import *
import math


def warp_band(parts, text: str, v0_edge, v1_edge, gap: float = 0.02):
    """Petakan satu baris huruf ke trapesium: tepi bawah glyph->v0_edge, puncak glyph->v1_edge."""
    widths = []
    for ch in text:
        b = glyph_bounds(ch)
        widths.append(max(b[2] - b[0], 1))
    total = sum(widths)
    usable = 1 - gap * (len(text) - 1)
    # helper map point
    def mapper(u_base, span):
        def P(pt):
            xmin, ymin, xmax, ymax = glyph_bounds(ch_cur)
            u = u_base + span * (pt[0] - xmin) / (xmax - xmin)
            v = (pt[1] - ymin) / (ymax - ymin)
            b0 = lerp(v0_edge[0], v0_edge[1], u)
            b1 = lerp(v1_edge[0], v1_edge[1], u)
            return lerp(b0, b1, v)
        return P
    cursor = 0.0
    for ch, w in zip(text, widths):
        span = usable * w / total
        ch_cur = ch
        # reconstruct path with custom P
        rec = DecomposingRecordingPen(GS)
        GS[CMAP[ord(ch)]].draw(rec)
        xmin, ymin, xmax, ymax = glyph_bounds(ch)
        cmds = []
        def P(pt):
            u = cursor + span * (pt[0] - xmin) / (xmax - xmin)
            v = (pt[1] - ymin) / (ymax - ymin)
            return lerp(lerp(v0_edge[0], v0_edge[1], u), lerp(v1_edge[0], v1_edge[1], u), v)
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
        parts.append("".join(cmds))
        cursor += span + usable * gap / (len(text) - 1) if len(text) > 1 else 0


def build_solid(R=112.0, gap=0.03, y_gap=0.0):
    TL = (CX - R / 2, CY - R * math.sqrt(3) / 2)
    TR = (CX + R / 2, CY - R * math.sqrt(3) / 2)
    L = (CX - R, CY)
    Rt = (CX + R, CY)
    BL = (CX - R / 2, CY + R * math.sqrt(3) / 2)
    BR = (CX + R / 2, CY + R * math.sqrt(3) / 2)
    parts = []
    # baris atas: suku, bawah glyph di garis tengah L-Rt, puncak di TL-TR
    warp_band(parts, "SUKU", (L, Rt), (TL, TR), gap=gap)
    # baris bawah: log, bawah glyph di BL-BR, puncak di L-Rt
    warp_band(parts, "LOG", (BL, BR), (L, Rt), gap=gap)
    body = f'  <g fill="{INK}">\n' + "\n".join(f'    <path d="{d}"/>' for d in parts) + "\n  </g>"
    return wrap_svg(256, 256, "sukulog - siluet huruf membentuk baut pejal", body)


if __name__ == "__main__":
    for i, (r, gap) in enumerate(((104, 0.02), (112, 0.025), (116, 0.035), (112, 0.05))):
        (OUT / f"solid-{i}.svg").write_text(build_solid(r, gap), encoding="utf-8")
    print("ok")

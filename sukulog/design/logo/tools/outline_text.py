"""Ekstrak outline teks ke path SVG dari file TTF (fontTools)."""
from __future__ import annotations

import argparse
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen


def glyph_path(font: TTFont, ch: str, size: float):
    cmap = font.getBestCmap()
    glyph_name = cmap[ord(ch)]
    gs = font.getGlyphSet()
    pen = SVGPathPen(gs)
    scale = size / font["head"].unitsPerEm
    tp = TransformPen(pen, (scale, 0, 0, -scale, 0, 0))
    gs[glyph_name].draw(tp)
    return pen.getCommands(), font["hmtx"][glyph_name][0] * scale


def main() -> None:
    p = argparse.ArgumentParser()
    p.add_argument("text")
    p.add_argument("--font", required=True)
    p.add_argument("--size", type=float, default=100)
    p.add_argument("--tracking", type=float, default=0)
    args = p.parse_args()
    font = TTFont(args.font)
    x = 0.0
    for ch in args.text:
        d, adv = glyph_path(font, ch, args.size)
        print(f"{ch}\tadv={adv:.2f}\tx={x:.2f}\t{d}")


if __name__ == "__main__":
    main()

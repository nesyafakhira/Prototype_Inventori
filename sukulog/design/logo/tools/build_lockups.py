"""Bangun lockup horizontal untuk konsep A (Rak S) dan B (Jalur S)."""
from __future__ import annotations

from pathlib import Path
from brand_paths import nut_path, wordmark_paths

A_SYMBOL = "M56 54 L70 40 L186 40 L200 54 L200 134 L186 148 L96 148 L96 176 L186 176 L200 190 L200 202 L186 216 L70 216 L56 202 L56 122 L70 108 L160 108 L160 80 L70 80 L56 66 Z"
B_SYMBOL = "M72 16 H184 A56 56 0 0 1 240 72 V184 A56 56 0 0 1 184 240 H72 A56 56 0 0 1 16 184 V72 A56 56 0 0 1 72 16 Z M58 48 H198 V148 H98 V168 H198 V208 H58 V108 H158 V88 H58 Z"


def wrap_svg(width: int, title: str, body: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {width} 256" width="{width}" height="256" '
        f'role="img" aria-labelledby="title">\n  <title id="title">{title}</title>\n{body}\n</svg>\n'
    )


def text_group(items, x_offset: float, fill: str = "#111111") -> str:
    parts = []
    for it in items:
        rule = ' fill-rule="evenodd"' if it["evenodd"] else ""
        parts.append(f'      <path id="{it["id"]}"{rule} d="{it["d"]}"/>')
    return (
        f'  <g id="wordmark" fill="{fill}" transform="translate({x_offset:.0f} 0)">\n'
        + "\n".join(parts)
        + "\n  </g>"
    )


def build_lockup(kind: str) -> None:
    text_size = 180.0
    baseline = 174.0
    tracking = 1.4
    pad = 56.0

    # ukuran simbol: tinggi tinta ~168-172 px, sejajar x-height kata
    if kind == "a":
        scale = 164.0 / 176.0
        sym_x = pad - 56 * scale
        sym_y = 128 - 128 * scale
        sym_inner = (
            f'    <path id="simbol-rak-s" d="{A_SYMBOL}" transform="translate({sym_x:.1f} {sym_y:.1f}) scale({scale:.4f})"/>'
        )
        sym_w = 144 * scale
    else:
        scale = 168.0 / 224.0  # tinta kotak 224 unit (16..240)
        sym_x = pad - 16 * scale
        sym_y = 128 - 128 * scale
        sym_inner = (
            f'    <path id="simbol-jalur-s" fill-rule="evenodd" d="{B_SYMBOL}" '
            f'transform="translate({sym_x:.1f} {sym_y:.1f}) scale({scale:.4f})"/>'
            f'\n    <rect id="modul" x="{sym_x + 115 * scale:.1f}" y="{sym_y + 115 * scale:.1f}" '
            f'width="{26 * scale:.1f}" height="{26 * scale:.1f}" rx="{6 * scale:.1f}"/>'
        )
        sym_w = 168.0

    gap = 38.0
    text_x = pad + sym_w + gap
    items, text_w = wordmark_paths(text_size, baseline, 0.0, tracking)
    # wordmark_paths mulai dari 0, geser lewat group transform
    width = round(text_x + text_w + pad)
    body = (
        f'  <g id="symbol" fill="#111111">\n{sym_inner}\n  </g>\n'
        + text_group(items, text_x)
    )
    name = "a-lockup-v3" if kind == "a" else "b-lockup-v3"
    out = Path(f"design/logo/work/{name}.svg")
    out.write_text(wrap_svg(width, f"sukulog lockup konsep {kind.upper()}", body), encoding="utf-8")
    print(out, width)


if __name__ == "__main__":
    build_lockup("a")
    build_lockup("b")



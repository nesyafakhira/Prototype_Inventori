"""Bangun lockup kata C dan simbol baut C dengan path bersama."""
from __future__ import annotations

from pathlib import Path
from brand_paths import nut_path, wordmark_paths

TITLE = "sukulog concept C — Baut O"


def main() -> None:
    # Simbol saja (untuk favicon / app icon): heksagon 176 px di kanvas 256
    d = nut_path(128, 128, 88, 37, 7)
    symbol = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256" role="img" aria-labelledby="title">
  <title id="title">{TITLE} (simbol)</title>
  <path fill="#111111" fill-rule="evenodd" d="{d}"/>
</svg>
'''
    Path("design/logo/work/c-symbol-v3.svg").write_text(symbol, encoding="utf-8")

    items, text_w = wordmark_paths(200.0, 188.0, 40.0, 1.6, True)
    width = round(text_w + 80)
    parts = []
    for it in items:
        rule = ' fill-rule="evenodd"' if it["evenodd"] else ""
        parts.append(f'    <path id="{it["id"]}"{rule} d="{it["d"]}"/>')
    lockup = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {width} 256" width="{width}" height="256" role="img" aria-labelledby="title">
  <title id="title">{TITLE} (wordmark)</title>
  <g id="wordmark" fill="#111111">
{chr(10).join(parts)}
  </g>
</svg>
'''
    Path("design/logo/work/c-lockup-v3.svg").write_text(lockup, encoding="utf-8")
    print("c lockup", width)


if __name__ == "__main__":
    main()

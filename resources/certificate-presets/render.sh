#!/usr/bin/env bash
# Rebuilds the gallery backgrounds from the SVG sources in this folder.
# Needs a Chromium/Chrome binary (first argument or $CHROME) and ImageMagick's `convert`.
# Output: <name>.png (A4 landscape at 300 dpi, 256-colour palette so the app can swap the
# key colour for the college's brand colour) and <name>-thumb.png (gallery preview).
set -euo pipefail

cd "$(dirname "$0")"
chrome="${1:-${CHROME:-chromium}}"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

for svg in *.svg; do
    name="${svg%.svg}"
    printf '<!doctype html><style>*{margin:0}svg{display:block;width:3508px;height:2480px}</style>%s' "$(cat "$svg")" > "$work/$name.html"
    HOME="$work" "$chrome" --headless --disable-gpu --no-sandbox --hide-scrollbars --user-data-dir="$work/profile" \
        --force-device-scale-factor=1 --window-size=3508,2480 --screenshot="$work/$name.png" "file://$work/$name.html" >/dev/null 2>&1
    convert "$work/$name.png" -alpha off -dither None -colors 256 -define png:compression-level=9 "PNG8:$name.png"
    convert "$work/$name.png" -alpha off -resize 880x -dither None -colors 256 -define png:compression-level=9 "PNG8:$name-thumb.png"
    echo "rendered $name"
done

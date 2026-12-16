"""Generate PWA icons for the AngkasaBooth decoration app.

Renders the Angkasa Digital mark (same geometry as
frontend/shared/src/components/AngkasaLogo.vue) on the brand plum ink
background, so the installed app shows the same logo as the app header.
"""
import math
from pathlib import Path

from PIL import Image, ImageDraw

OUT = Path(__file__).resolve().parent.parent / "public" / "icons"
OUT.mkdir(parents=True, exist_ok=True)

BG = "#15102f"
WHITE = "#fbf9ff"

# Supersampling factor for smooth edges.
SS = 4

# Logo geometry, in the 120x120 viewBox of AngkasaLogo.vue.
RECTS = (
    # (x, y, w, h, radius, rotation_degrees, pivot_x, pivot_y)
    (17, 24, 38, 72, 7, -7, 36, 60),
    (65, 20, 38, 72, 7, 6, 84, 56),
)
ORBIT = ((8, 74), (32, 54), (62, 72), (112, 46))  # cubic bezier p0..p3
ORBIT_WIDTH = 9
DOTS = ((34, 40, 5.5), (84, 36, 4.5))


def bezier_points(p0, p1, p2, p3, steps=80):
    pts = []
    for i in range(steps + 1):
        t = i / steps
        u = 1 - t
        x = u**3 * p0[0] + 3 * u**2 * t * p1[0] + 3 * u * t**2 * p2[0] + t**3 * p3[0]
        y = u**3 * p0[1] + 3 * u**2 * t * p1[1] + 3 * u * t**2 * p2[1] + t**3 * p3[1]
        pts.append((x, y))
    return pts


def rotated_rect_mask(x, y, w, h, r, deg, px, py, scale):
    """Mask (255 = mark) of one rounded rectangle rotated about its pivot."""
    rx0, ry0 = x * scale, y * scale
    rx1, ry1 = (x + w) * scale, (y + h) * scale
    ppx, ppy = px * scale, py * scale

    pad = 12 * scale
    left = min(rx0, ppx) - pad
    top = min(ry0, ppy) - pad
    right = max(rx1, ppx) + pad
    bottom = max(ry1, ppy) + pad
    bw = int(math.ceil(right - left))
    bh = int(math.ceil(bottom - top))

    box = Image.new("L", (bw, bh), 0)
    ImageDraw.Draw(box).rounded_rectangle(
        [rx0 - left, ry0 - top, rx1 - left, ry1 - top], radius=r * scale, fill=255
    )

    # Move the pivot to the box centre, rotate about it, then move it back.
    # PIL rotates counter-clockwise, SVG rotates clockwise -> negate the angle.
    pbx, pby = ppx - left, ppy - top
    dx, dy = pbx - bw / 2, pby - bh / 2
    shifted = Image.new("L", (bw, bh), 0)
    shifted.paste(box, (int(round(-dx)), int(round(-dy))))
    rotated = shifted.rotate(-deg, resample=Image.BICUBIC, center=(bw / 2, bh / 2))
    out = Image.new("L", (bw, bh), 0)
    out.paste(rotated, (int(round(dx)), int(round(dy))))
    return out, left, top


def logo_mask(size, scale, offset):
    """255 where the mark is painted, 0 where the background shows through."""
    mask = Image.new("L", (size, size), 0)

    for x, y, w, h, r, deg, px, py in RECTS:
        rect, left, top = rotated_rect_mask(x, y, w, h, r, deg, px, py, scale)
        mask.paste(rect, (int(round(left + offset[0])), int(round(top + offset[1]))), rect)

    draw = ImageDraw.Draw(mask)
    orbit = [(x * scale + offset[0], y * scale + offset[1]) for x, y in bezier_points(*ORBIT)]
    width = max(1, int(ORBIT_WIDTH * scale))
    draw.line(orbit, fill=0, width=width, joint="curve")
    cap = width / 2
    for (cx, cy) in (orbit[0], orbit[-1]):
        draw.ellipse([cx - cap, cy - cap, cx + cap, cy + cap], fill=0)

    for cx, cy, r in DOTS:
        px, py = cx * scale + offset[0], cy * scale + offset[1]
        rr = r * scale
        draw.ellipse([px - rr, py - rr, px + rr, py + rr], fill=0)

    return mask


def render(size, maskable=False):
    big = size * SS
    # Non-maskable icons fill the canvas; maskable ones keep the inner 80% safe circle.
    scale = big / 120 * (0.72 if maskable else 1.0)
    offset = (big / 2 - 60 * scale, big / 2 - 60 * scale)
    mask = logo_mask(big, scale, offset)
    img = Image.composite(Image.new("RGB", (big, big), WHITE), Image.new("RGB", (big, big), BG), mask)
    return img.resize((size, size), Image.LANCZOS)


def main():
    for size, name in ((192, "icon-192.png"), (512, "icon-512.png")):
        render(size).save(OUT / name, optimize=True)
        print("wrote", OUT / name)

    render(512, maskable=True).save(OUT / "icon-maskable-512.png", optimize=True)
    print("wrote", OUT / "icon-maskable-512.png")

    # Apple touch icon (no transparency, no rounded corners applied by iOS).
    render(180).save(OUT / "apple-touch-icon.png", optimize=True)
    print("wrote", OUT / "apple-touch-icon.png")


if __name__ == "__main__":
    main()

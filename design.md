# Design: AngkasaBooth

The locked system. Every Hallmark run reads this first and pages share it.

## System
- Genre: modern-minimal
- Shape of the first page: app screen (kiosk, editor, admin); landing is a tabbed marketing page
- Theme: brand (plum ink, lilac accent, Plus Jakarta Sans)
- Axes: light/grotesk-sans/cool · posture: kept (app screens), Stage (landing)

## Tokens
`frontend/shared/src/styles/tokens.css` is the source of truth. The roles:
```css
:root {
  --color-paper: #f7f5fb;  --color-paper-2: #efecf7;  --color-paper-3: #e4dff2;
  --color-ink: #15102f;  --color-ink-2: #2a2545;  --color-muted: #5c5773;
  --color-rule: #d8d3e6;
  --color-accent: #5854a6;  --color-accent-ink: #fbf9ff;  --color-focus: #5854a6;
  --font-display: "Plus Jakarta Sans", sans-serif;  --font-body: "Plus Jakarta Sans", sans-serif;
  --radius-card: 20px;  --radius-pill: 999px;  --shadow-card: 0 8px 30px rgba(21,16,47,.08);
}
```
The spacing scale, type scale, easings and durations live in `tokens.css`.

## Controls
- Primary: plum fill, lilac text, pill radius, 44px tall
- Secondary: paper fill, rule border, same radius and height
- App controls: 36 to 40px with a 44px hit target

## Motion
- Character: calm; one reveal at most; state changes only. Under reduced motion everything ends at once.

## Exports
`tokens.css` in `frontend/shared/src/styles`. Tailwind names in each app's `tailwind.config.js`.

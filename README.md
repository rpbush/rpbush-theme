# rpbush-theme

WordPress FSE child theme for **rpbush.com — Heimat & Home**, an American-German publication based in the Kaiserslautern Military Community (Rheinland-Pfalz, Germany).

This repo is the **design source mirror** of the live theme. It exists so the theme can be loaded into design-review tooling (Claude Design, etc.) for visual iteration outside the deploy pipeline.

## What this is

- Parent theme: `edublock-pro` (third-party FSE theme — not included here)
- This repo: the `edublock-pro-child` child theme that overrides + extends it
- Live host: web-server (Hetzner CPX42), WordPress 6.9.4, deployed via `docker cp` into a named Docker volume — see the canonical site project at `web-server/sites/rpbush.com/` (private)
- Source of truth for code: this repo (mirrored into the private host repo)
- Design surface: `style.css`, `theme.json`, `parts/`, `templates/`, `patterns/`

## What this is NOT

- Not a deployable artifact on its own (needs the parent `edublock-pro` theme + a WordPress install)
- Not the place to make production changes — design iteration happens here, code lands in the private host repo, then deploys

## Brand snapshot

- **Palette:** Warm German Dark — canvas `#1a2129`, sandstone accent `#c8b88a`, muted text on dark
- **Type:** Inter Variable for body (17px / 1.65), JetBrains Mono for kickers + monospace UI
- **Voice:** primary-source-anchored, no em-dashes, no AI-fingerprint phrasing, no universal-expat-blog framing
- **Audience:** American military community in the KMC (primary), German readers (secondary, via planned bilingual companions)

Full brief: see [`DESIGN-BRIEF.md`](./DESIGN-BRIEF.md).

## Layout

```
edublock-pro-child/
├── style.css                  # all custom CSS (4000+ lines, versioned via header)
├── functions.php              # enqueue + custom block render + schema include
├── theme.json                 # FSE color / typography / spacing tokens
├── inc/
│   └── schema-tourist-attraction.php   # TouristAttraction JSON-LD for day-trip-guide posts
├── templates/                 # FSE templates
│   ├── home.html              # active under show_on_front=posts (renders edition strip)
│   ├── single.html
│   ├── archive.html
│   ├── page.html
│   ├── search.html
│   ├── index.html
│   └── 404.html
├── parts/
│   ├── header.html
│   ├── footer.html
│   └── editions/
│       └── spring-2026-heimat-kmc.html   # active homepage edition
└── assets/
    ├── rb-monogram.png        # header brand mark
    └── js/
        ├── rp-lightbox-captions.js
        ├── rp-justified-gallery.js
        └── rp-misconceptions.js
```

## Screenshots

Current live state of key templates lives in [`screenshots/`](./screenshots) for design-review context.

## License

All code in this repo is © Ryan Bush, all rights reserved. Published for design-review purposes; not a permissive open-source license.

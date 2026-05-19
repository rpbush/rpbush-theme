# Design Brief — rpbush.com / Heimat & Home

A working brief for design-review tooling (Claude Design). Tells you what the publication is, who it's for, what visual register it operates in, what's working, and what's currently broken on the design side.

---

## What this is

**Heimat & Home** is a personal publication by an American-German family living in the Kaiserslautern Military Community (KMC) — a mid-sized industrial city in the Rheinland-Pfalz state of southwest Germany, home to Ramstein Air Base and the largest concentration of US military personnel in Europe outside the continental United States.

- **Authors:** Ryan Bush (retired US military, in Kaiserslautern since Sept 2018), Samira Fattal (German-born educator, founder of Mathe Coach)
- **Subject matter:** German bureaucratic processes for Americans, regional history and travel in the Pfalz / Mittelrhein / Eifel / Vosges / Alsace, family logistics across two passport systems, photography from day trips and hikes
- **Tone:** primary-source-anchored, plain-spoken, first-person from documented experience. Anti-listicle, anti-affiliate, anti-"10 tips" expat-blog patterns.

This is not a generic expat blog. It reads more like a regional publication — closer in spirit to *Granta*, *The Drift*, or a regional historical society journal than to "American In Germany.com." The design should reinforce that distinction.

---

## Audience

| Primary | Secondary |
|---|---|
| American military community + civilian contractors in the KMC | German readers (planned bilingual companions, currently EN-only) |
| Newcomers researching bureaucracy + first-year logistics | Long-time American residents already past the paperwork |
| Day-trip planners using the site as a printable trip guide | Regional-history readers |

Reading context: **mostly mobile** (phone in hand at a Behörde appointment, or planning a Saturday drive), **desktop secondary** (Sunday-evening trip planning, dense bureaucracy explainers).

---

## Brand identity

### Naming

- **Site title:** *Heimat & Home* (bilingual, publication-style — locked 2026-05-10)
- **Domain:** rpbush.com (`R`yan + `P`atrick + `Bush` — author's full name)
- **Author byline-surname convention:** Samira is currently **Samira Fattal** in all bylines, schema, and chrome until a German Standesamt name-change to Bush clears. Do not write "Samira Bush" in any visible copy.

### Logo

Two-tier visual mark:
- **Header logo:** Minimal — a single ridge-and-sun sandstone monogram, no disk, sized to match the text-stack height (~37px). File: `assets/rb-monogram.png`.
- **Favicon:** Same monogram source, WordPress rasterizes at 16/32/192/512.
- **Full disk+ridge+wordmark** version exists for OG/social cards but is not used in chrome.

### Color palette (Warm German Dark)

```
--rp-canvas:           #1a2129    /* page background, dark blue-slate */
--rp-canvas-elevated:  #232a33    /* card surfaces, slightly raised  */
--rp-accent:           #c8b88a    /* sandstone — single accent color */
--rp-text:             #e8e6e0    /* warm off-white body            */
--rp-text-secondary:   #b8b4ac    /* secondary text, dimmer warm    */
--rp-text-muted:       #8a867f    /* muted: kickers, captions, meta */
--rp-rule:             #3a4250    /* hairline rules, borders        */
```

**One accent color only.** Sandstone (`#c8b88a`) is used sparingly: vertical accent bars on H2s, link hover underline, byline-card kickers (via the muted variant), pull quotes (planned), TOC chevron. Never as a solid fill across large areas. Inspired by the actual sandstone of the region's castles and the Kaiserpfalz wall.

### Typography

```
--rp-font:        'Inter Variable', system-ui, sans-serif    /* body, headings   */
--rp-font-mono:   'JetBrains Mono', ui-monospace, monospace  /* kickers, UI      */
```

| Element | Family | Size | Weight | Line-height | Notes |
|---|---|---|---|---|---|
| Body paragraph | Inter | 17px | 400 | 1.65 | reading-optimized |
| H1 (page title) | Inter | 56px desktop / 36px mobile | 700 | 1.10 | -0.5px letter-spacing |
| H2 (section) | Inter | 28px | 600 | 1.20 | -0.3px letter-spacing |
| H3 (subsection) | Inter | 22px | 600 | 1.25 | tight |
| Kicker / role / category | JetBrains Mono | 11px | 600 | — | uppercase, 1px letter-spacing, muted color |
| Pull-quote (planned) | Inter | 32-40px | 500 | 1.30 | italic, sandstone rule on left, no box |
| Caption / meta | Inter | 14px | 400 | 1.5 | text-secondary color |

### Voice rules (have to be enforced visually too)

- **No em-dashes anywhere** (en-dash is fine for ranges). Replace with commas, periods, or parentheses.
- **No AI-fingerprint phrasing** ("It's important to note that...", "In conclusion...", "Whether you're a... or a...").
- **No universal expat-blog framing** ("Top 10 things to do in...", "The ultimate guide to...").
- **Primary-source anchoring** — every regulation claim has an "as of [month year]" qualifier; bureaucratic posts cite primary sources (gesetze-im-internet.de, the relevant Landesbehörde).

This affects design choices: section labels should sound like *publication chrome* ("Photo essay," "Field notes," "Dispatch"), not blog UI ("Latest Posts," "Recent Articles," "You Might Also Like").

---

## Visual references

**Yes / aspire to:**
- *The Drift Magazine* — long-form publication, sparse type-led layout
- *Sidetracked Magazine* — large evocative landscape photography + restrained chrome
- *Outpost Journal* — magazine-grid editorial blocks
- *Are.na* — minimal, type-forward, restrained color
- Regional historical society publications — dense type, plate-style photographs

**No / actively avoid:**
- Generic WordPress travel-blog themes with rotating sliders + "Subscribe!" interrupts
- Expat-blog UI: "Top 10..." cards, affiliate-CTA buttons, gradient overlays on every photo
- Medium / Substack default styling
- Material Design / Bootstrap card patterns

---

## Current page inventory (live state)

| Template | Role | Status |
|---|---|---|
| `templates/home.html` | Homepage — renders the active seasonal "edition" via `parts/editions/<slug>.html` | **In design iteration**, Edition 01 = `spring-2026-heimat-kmc` |
| `templates/single.html` | Single blog post (all registers) | Working — gallery + float images + caption system |
| `templates/archive.html` | Category / tag / author archives | Default, needs design pass |
| `templates/page.html` | Static pages (About, Impressum, etc.) | **About page currently weak** (see below) |
| `templates/search.html`, `index.html`, `404.html` | Fallbacks | Default |

### Header / footer

- `parts/header.html` — minimal: monogram + wordmark + 4-item nav (Bureaucracy / Travel / Events / Heimat). No search, no social icons in chrome.
- `parts/footer.html` — minimal: copyright + Impressum / Datenschutz / Cookie / Disclaimer links.

### Homepage edition system

The homepage is a **seasonal long-scroll editorial** (rotates quarterly):
1. Full-bleed hero photograph + kicker + headline + subhead
2. *A note from this edition* — dispatch paragraph from Ryan
3. *Featured this edition* — single featured post card
4. *Photo essay* — 3-photo strip + caption + photographer credit
5. Quiet category nav strip
6. *Recent* — 3 posts in a magazine-grid pattern (image cards with title overlay)

This pattern is **working** and feels right. The pieces inside it can be tuned but the macro-IA is locked.

---

## What's currently broken (call-out list)

### About page (`/about/`) — primary fix target

The About page is **not at publish quality**. Specific issues to address in a redesign pass:

1. **H2 grid alignment** — H2 headings break the body text grid, sitting offset further left than the paragraph column. They should align to the body text or to a designed prefix-indent grid.
2. **Author bylines unbalanced** — two-column author masthead exists but Ryan's bio is ~2× the length of Samira's, so the columns look ragged. Either redesign the cards so length-difference is hidden (equal-height summary cards with a "more →" link to fuller author pages), or rebalance the copy. Don't pad Samira's bio with filler.
3. **Pull-quote is a flat white box** — using the parent theme's default `wp:pullquote` styling, which clashes with the rest of the dark palette. Needs a real treatment: probably a vertical sandstone rule on the left, larger serif or weight-tuned Inter, italic, no box.
4. **Reads as drafted, not designed** — sections are correct but visual hierarchy is weak. Editorial register should match the homepage's seasonal-edition feel.

The whole "Who is writing" + "Why this site exists" + "What you will find here" sequence is the right *content* but needs a real design pass.

### Other areas worth a review pass (lower priority)

- **Archive pages** — `templates/archive.html` is parent-theme default; would benefit from a magazine-index treatment matching the homepage *Recent* pattern.
- **Single post (bureaucratic register)** — works but dense; visual aids (callouts, primary-source markers, "as of date" badges) could be unified into a consistent component vocabulary.
- **Pullquote / blockquote** generally — currently inconsistent across post registers; one canonical treatment would help.

---

## Constraints (real ones)

- **WordPress FSE child theme** — all output must be Gutenberg-block-compatible HTML. No build step, no React. Pure CSS + minimal JS.
- **Parent theme** is `edublock-pro` (third-party, FSE) — child theme overrides cascade-style via `style.css` enqueued *after* the parent.
- **Deploy path:** files go from this repo into the private host repo, then `docker cp` into a named Docker volume on the live server. Theme version bumps in both `style.css` Version: header and `functions.php $child_version` to bust browser caches.
- **No external font hosting** — Google Fonts is OK; nothing self-hosted that requires WP plugin gymnastics.
- **GDPR** — the site is German-hosted, behind Cloudflare, and runs a Complianz consent banner. Any design pattern that adds third-party requests (web fonts, analytics, embeds) must be cookie-banner-aware.

---

## Workflow (back to this repo)

1. You produce a redesign (HTML + CSS, or full page mockup) in Claude Design.
2. Export → either standalone HTML or "handoff to Claude Code."
3. The exported design is integrated by the site's Claude Code agent into the child theme's actual files (`style.css`, `parts/`, `templates/`), version-bumped, and deployed via `docker cp` to the live host.
4. Screenshots of the result land back in `screenshots/` for the next iteration.

This repo is the design-source mirror. **Code changes happen here first, then propagate to the private host repo for deployment.** Don't take design dependencies that can't be expressed in WordPress FSE / pure CSS.

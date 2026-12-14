# Design System — Rowad Al-Omaraa Schools (`rowad-alomaraa`)

<!-- impeccable:design-schema 1 -->

## Visual Aesthetic

**Modern Child-Friendly Dual-Track Campus** — warm, welcoming, contemporary school design suited for children and families, uniting official Royal Teal (`#0C7177`) and Royal Plum (`#74256D`) with Olive Gold (`#B3B97D`), warm Sunshine (`#F4B942`), rounded geometry (`10px`–`24px` cards, pill buttons), bespoke flat-gouache children's illustrations (`assets/illustrations/`), real campus photography (`assets/media/`), a sticky responsive Header, and an interactive multi-slide Hero Slider.

## Track Architecture

The WordPress theme toggles dynamically between tracks via `[data-track]` and document `dir`/`lang`:
- **National Track (`[data-track="national"]`):** Arabic `dir="rtl"`, Deep Royal Teal `#0C7177`, official teal crown emblem (`assets/brand/logo-national.webp`).
- **International Track (`[data-track="international"]`):** English `dir="ltr"`, Royal Plum `#74256D`, official plum crown emblem (`assets/brand/logo-international.jpeg`).

## Color Tokens (`rowad-alomaraa/assets/css/tokens.css`)

| Role | Token | Value | Usage |
|---|---|---|---|
| Ground | `--ground` | `#F7FAFA` | Airy modern school canvas |
| Surface | `--surface` | `#FFFFFF` | Cards, panels, sticky header, modals |
| Subtle Surface | `--surface-subtle` | `#EEF4F4` | Soft tints, track switch track |
| Ink Bar | `--ink-bar` | `#102426` | Top utility bar & toast background |
| Primary Ink | `--ink` | `#132224` | Headings and primary copy |
| Muted Ink | `--ink-muted` | `#4D6265` | Secondary captions & labels |
| Sunshine Accent | `--sunshine` | `#F4B942` | Kid-friendly primary hero CTAs, slider dots, highlights |
| Heritage Gold | `--gold` | `#B3B97D` | Shared official logo accent |
| National Primary | `--brand` (`national`) | `#0C7177` | National buttons, active states, sidebar header |
| International Primary | `--brand` (`international`) | `#74256D` | International buttons, active states, sidebar header |

## Typography

- **Arabic National (`national`):** `Readex Pro` (400–700) for modern friendly Arabic display and UI.
- **English International (`international`):** `Nunito` (700–800) for warm friendly rounded headings + `Onest` (400–700) for crisp UI body and tabular data.

## Bespoke Illustrations & Public Components

- **Bespoke Children's Illustrations (`rowad-alomaraa/assets/illustrations/`):**
  - `kids-welcome.png` — welcoming kindergarten & elementary students on Gateway.
  - `kids-learning.png` — Saudi boy & girl reading & exploring together in Academic Vision sections.
  - `kids-bus.png` — cheerful school bus with waving children and GPS pin in Transport/Bus sections.
- **Interactive Hero Slider (`assets/js/public.js`):** Full-width multi-slide showcase with real campus photos, dark directional gradient scrims for crisp contrast, auto-advance (pause on hover), dots, prev/next arrows, and touch swipe.
- **Sticky Modern Header (`header.php`):** Rendered across all public routes (`/`, `/national/`, `/international/`, and inner pages) with logo, navigation links, Dual-Track switcher, Portal Login button, and responsive mobile drawer.

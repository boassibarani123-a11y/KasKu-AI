---
name: "KasKu AI Design System"
description: "Calm, trustworthy, friendly personal finance design system for Indonesian students and young professionals."
---

## Overview

KasKu AI is a mobile-first, responsive Progressive Web App for personal finance tracking tailored to Indonesian students and young professionals. The visual direction is calm, trustworthy, and friendly—avoiding both stiff corporate-bank aesthetics and overly playful startup clichés.

Soft, tactile **Neumorphism** surfaces (`#EEF1F6`) paired with dual light/dark extruded shadows, vivid violet (`#6D5BD0`) primary actions, complementary teal-mint/coral financial indicators, warm amber AI accents, and tabular Plus Jakarta Sans numerals create a calm, physical-feeling financial workspace. Light mode only, with 4.5:1+ contrast, 44px minimum touch targets, visible focus states, and sentence-case copy in Indonesian throughout.

## Colors

The palette anchors on a unified soft cool-gray canvas (`#EEF1F6`) for both background and cards so extruded and inset neumorphic shadows define depth naturally, paired with vivid violet (`#6D5BD0`) primary actions.

- **Primary & Primary Soft:** Vivid violet (`#6D5BD0`) drives primary buttons, active icons, and progress bars with crisp white text (`#FFFFFF`). Soft lavender (`#E4E0FA`) fills subtle highlight containers with deep violet-ink text (`#43319E`).
- **AI Accent (Amber):** Warm amber (`#F59E0B`) is reserved strictly for AI moments—sparkle icons, AI category auto-suggestions, receipt-scan verification labels, and AI insight cards—keeping AI features distinct from the violet UI.
- **Semantic Finance Roles:** Clear coral-red (`#DC2626`) for expenses and fresh teal-mint (`#0D9488`) for income communicate cashflow direction alongside icons and +/- prefixes.
- **Neutrals:** Deep slate-ink (`#181A20`) for crisp readability, cool muted slate (`#565C6E`) for secondary labels, and soft highlight/shadow borders (`#D8DCE6`).

```yaml
colors:
  background: "#EEF1F6"
  on-background: "#181A20"
  surface: "#EEF1F6"
  on-surface: "#181A20"
  surface-subtle: "#E3E7F0"
  on-surface-subtle: "#464B5B"
  muted: "#565C6E"
  border: "#D8DCE6"
  primary: "#6D5BD0"
  on-primary: "#FFFFFF"
  primary-soft: "#E4E0FA"
  on-primary-soft: "#43319E"
  ai-accent: "#F59E0B"
  on-ai-accent: "#181A20"
  ai-surface: "#FFFBEB"
  on-ai-surface: "#78350F"
  ai-border: "#FDE68A"
  expense: "#C62828"
  on-expense: "#FFFFFF"
  expense-soft: "#FEF2F2"
  on-expense-soft: "#991B1B"
  income: "#0D9488"
  on-income: "#1D1D1D"
  income-soft: "#CCFBF1"
  on-income-soft: "#115E59"
```

## Typography

**Plus Jakarta Sans** is used across all roles for its clean geometric warmth and clear legibility at small sizes. All monetary figures (`Rp 1.250.000`), percentages, and dates use `font-variant-numeric: tabular-nums` (`tabular-nums`) so columns and amounts align cleanly. Sentence case is used everywhere—no all-caps labels or eyebrows.

```yaml
typography:
  display-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 44px
    fontWeight: 800
    lineHeight: 52px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 30px
    fontWeight: 800
    lineHeight: 38px
    letterSpacing: -0.4px
  headline-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 32px
    fontWeight: 700
    lineHeight: 40px
    letterSpacing: -0.3px
  headline-lg-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: -0.2px
  headline-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 22px
    fontWeight: 700
    lineHeight: 28px
    letterSpacing: -0.2px
  title-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 18px
    fontWeight: 700
    lineHeight: 24px
    letterSpacing: -0.1px
  title-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 13px
    fontWeight: 600
    lineHeight: 18px
    letterSpacing: 0px
  label-sm:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
  metric-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 32px
    fontWeight: 800
    lineHeight: 38px
    letterSpacing: -0.4px
    fontFeature: "tnum"
  metric-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 20px
    fontWeight: 700
    lineHeight: 26px
    letterSpacing: -0.2px
    fontFeature: "tnum"
```

## Layout & Spacing

Mobile-first fluid layout (`390px` viewport) with a persistent bottom tab bar (`Beranda`, `Transaksi`, center `+` button, `Asisten AI`, `Lainnya`). On desktop (`1024px+`), the navigation shifts to a persistent 240px left sidebar with the exact same 5 destinations, and content sits within a centered `max-w-5xl` container. A 4px base grid governs all spacing. All interactive controls maintain a minimum 44px touch target height.

```yaml
spacing:
  xs: 4px
  sm: 8px
  md: 12px
  lg: 16px
  xl: 20px
  2xl: 24px
  3xl: 32px
  section: 48px
```

## Elevation & Depth

Flat, tactile surfaces separated by 1px solid hairline borders (`#E4E2DA`) instead of heavy drop shadows. Elevated modals, bottom sheets, and floating action buttons use a minimal, crisp border paired with a subtle ambient lift (`0 4px 16px rgba(27, 31, 29, 0.08)`).

## Shapes

Consistent, approachable corner radii: `12px` (`rounded-md`) on inputs, buttons, and small chips; `16px` (`rounded-lg`) on cards, modals, and sheets; `9999px` (`rounded-full`) on pills, avatars, and the center `+` button.

```yaml
rounded:
  sm: 8px
  DEFAULT: 12px
  md: 12px
  lg: 16px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

Calm, responsive transitions (`150ms ease-out`) on hover, focus rings (`2px` visible emerald ring), and sheet/modal entrances. No decorative looping animations.

```yaml
motion:
  state-change:
    duration: 150ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
```

## Voice & Content Strategy

- **Language:** 100% Indonesian, warm and conversational yet clear and respectful ("Tahu ke mana uangmu pergi, tanpa ribet.").
- **Capitalisation:** Sentence case everywhere—headings, buttons, navigation items, badges, and table headers. Never use all-caps labels.
- **Currency & Numbers:** Always format Indonesian Rupiah as `Rp 1.250.000` (dot as thousands separator, space after `Rp`, no `,00` decimals unless needed).
- **AI Transparency:** Every AI-generated suggestion or extracted field is marked with the amber sparkle icon and clear human-in-the-loop phrasing (e.g., "Dibaca AI, periksa dulu").

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Chip** → `@components/chip.html` — `chip-action`, `chip-input`, `chip-with-icon`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`

---
name: Apex Tech Commerce
colors:
  surface: '#faf8ff'
  surface-dim: '#d2d9f4'
  surface-bright: '#faf8ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f2f3ff'
  surface-container: '#eaedff'
  surface-container-high: '#e2e7ff'
  surface-container-highest: '#dae2fd'
  on-surface: '#131b2e'
  on-surface-variant: '#444651'
  inverse-surface: '#283044'
  inverse-on-surface: '#eef0ff'
  outline: '#757682'
  outline-variant: '#c5c5d3'
  surface-tint: '#4059aa'
  primary: '#00236f'
  on-primary: '#ffffff'
  primary-container: '#1e3a8a'
  on-primary-container: '#90a8ff'
  inverse-primary: '#b6c4ff'
  secondary: '#006591'
  on-secondary: '#ffffff'
  secondary-container: '#39b8fd'
  on-secondary-container: '#004666'
  tertiary: '#3e2400'
  on-tertiary: '#ffffff'
  tertiary-container: '#5c3800'
  on-tertiary-container: '#ef9900'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#dce1ff'
  primary-fixed-dim: '#b6c4ff'
  on-primary-fixed: '#00164e'
  on-primary-fixed-variant: '#264191'
  secondary-fixed: '#c9e6ff'
  secondary-fixed-dim: '#89ceff'
  on-secondary-fixed: '#001e2f'
  on-secondary-fixed-variant: '#004c6e'
  tertiary-fixed: '#ffddb8'
  tertiary-fixed-dim: '#ffb95f'
  on-tertiary-fixed: '#2a1700'
  on-tertiary-fixed-variant: '#653e00'
  background: '#faf8ff'
  on-background: '#131b2e'
  surface-variant: '#dae2fd'
typography:
  display:
    fontFamily: Plus Jakarta Sans
    fontSize: 56px
    fontWeight: '800'
    lineHeight: 64px
    letterSpacing: -0.03em
  display-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 36px
    fontWeight: '800'
    lineHeight: 44px
    letterSpacing: -0.025em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 40px
    fontWeight: '700'
    lineHeight: 48px
    letterSpacing: -0.02em
  headline-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.02em
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.015em
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
  title-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 18px
    fontWeight: '600'
    lineHeight: 24px
  title-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '600'
    lineHeight: 24px
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  body-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
  label-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 20px
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '700'
    lineHeight: 16px
    letterSpacing: 0.04em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-mobile: 1rem
  margin: 3rem
  margin-mobile: 1rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2.5rem
---

## Brand & Style
This design system defines a high-precision, premium consumer technology commerce platform. The aesthetic merges contemporary minimalism with precise engineering clarity, avoiding visual noise to let device photography and technical specifications command center stage.

The emotional signature is trustworthy, futuristic, and friction-free. Interfaces prioritize rapid cognitive comprehension through strict typographic structure, generous negative space, and deliberate chromatic cues. High-contrast typography pairs with measured depth to evoke the clean, tactile feel of premium gadget retail environments.

## Colors
The palette balances structural authority with reactive tactical triggers:

- **Primary (`#1E3A8A`)**: Anchor elements, master navigation bars, key purchase CTAs, and active checkout flows.
- **Secondary (`#0EA5E9`)**: Interactive accents, state transitions, category highlight chips, and link hover states.
- **Tertiary / Accent (`#F59E0B`)**: Time-sensitive triggers, flash deals, limited inventory signals, and verified customer rating stars.
- **Neutrals**:
  - Surface base: `#FFFFFF` for primary canvas and product cards.
  - Surface alternate: `#F8FAFC` for alternating module bands, filter sidebars, and spec matrices.
  - Text primary: `#0F172A` (Slate-900) for high-contrast headlines and critical numbers.
  - Text secondary: `#475569` (Slate-600) for body copy, specs, and secondary metadata.
  - Border sub-tier: `#E2E8F0` for subtle element containment and division.

## Typography
The system employs a dual-font structure:

- **Display & Headings (Plus Jakarta Sans)**: Delivers a clean, geometric silhouette with open counters and contemporary energy suitable for brand statements, device names, and promotional hero units.
- **Body, Specs, & Microcopy (Inter)**: Provides systematic legibility for dense technical tables, component lists, pricing tiers, and checkout interactions.

All numeric prices utilize tabular figures (`tnum`) in Inter SemiBold or Bold to ensure vertical decimal alignment across multi-item carts and comparison tables.

## Layout & Spacing
The layout follows a fluid 12-column grid anchored inside a maximum container width of `1360px`.

- **Desktop (1024px+)**: 12-column grid, `margin: 3rem`, `gutter: 1.5rem`.
- **Tablet (768px – 1023px)**: 8-column grid, `margin: 2rem`, `gutter: 1.25rem`.
- **Mobile (< 768px)**: 4-column grid, `margin: 1rem`, `gutter: 1rem`.

Generous vertical rhythm separates featured device carousels, category selectors, and promotional banners with `space-xl` and dynamic section gaps to maintain breathing room and prevent visual fatigue in content-dense catalogs.

## Elevation & Depth
Depth relies on ambient, diffused light physics tinted with slate to preserve clarity without dark smudges:

- **Level 0 (Flat)**: Background `#FFFFFF` or `#F8FAFC` with hairline `#E2E8F0` border. Used for inert specs tables, static containers, and input fields.
- **Level 1 (Subtle / `shadow-sm`)**: `box-shadow: 0 1px 2px 0 rgba(15, 23, 42, 0.05)`. Applied to resting product cards, navigation bars, and category filter bars.
- **Level 2 (Lifted / `shadow-md`)**: `box-shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.08), 0 2px 4px -2px rgba(15, 23, 42, 0.04)`. Applied to dropdown panels, sticky checkout footers, and active filter panels.
- **Level 3 (Interactive Hover / `shadow-lg`)**: `box-shadow: 0 12px 20px -3px rgba(15, 23, 42, 0.12), 0 4px 6px -4px rgba(15, 23, 42, 0.04)`. Applied to hovered product cards, elevating 2px on the Y-axis.
- **Level 4 (Floating Modals / `shadow-xl`)**: `box-shadow: 0 24px 32px -6px rgba(15, 23, 42, 0.16)`. Applied to cart drawers, quick-view lightboxes, and comparison drawers.

## Shapes
Geometry uses clean, organic curvature aligned to modern hardware manufacturing standards:

- **Cards, Panels, Modals (`rounded-xl` / `rounded-2xl`)**: Product cards, banners, and feature containers use 12px to 16px corner radii to complement modern bezel curves.
- **Form Controls & Buttons (`rounded-lg` / `rounded-xl`)**: Standard buttons, quantity steppers, and input inputs default to 8px–12px.
- **Chips, Rating Badges, & Status Pills**: Retain full pill geometry (`rounded-full`) to differentiate metadata tags from clickable rectilinear containers.

## Components

### Buttons
- **Primary**: Background `#1E3A8A`, text `#FFFFFF`, radius `rounded-xl`, padding `12px 24px`. Hover state darkens slightly to `#172554` with subtle translateY(-1px).
- **Secondary**: Background transparent, border `1px solid #1E3A8A`, text `#1E3A8A`. Hover transitions to `#1E3A8A` at 5% opacity.
- **Accent / Flash Sale CTA**: Background `#F59E0B`, text `#0F172A`, bold font weight. Used strictly for timed promotions or immediate checkout actions.

### Product Cards
- Background `#FFFFFF`, border `1px solid #E2E8F0`, corner radius `16px` (`rounded-2xl`), padding `16px`.
- Aspect ratio for product image canvas is 1:1 against an isolated `#F8FAFC` inset box with `12px` (`rounded-xl`) internal radius.
- Rest state uses `shadow-sm`; hover state triggers `translateY(-2px)` and shifts to `shadow-lg` with a smooth 200ms cubic-bezier transition.

### Chips & Badges
- **Rating Stars**: Text and icon colored `#F59E0B` alongside aggregate scores in `#0F172A`.
- **Promo / Flash Sale Tag**: Background `#FEF3C7`, text `#B45309`, rounded-full, uppercase `label-sm` tracking.
- **Tech Spec Chip**: Background `#F8FAFC`, border `1px solid #E2E8F0`, text `#475569`, radius `rounded-full`.

### Inputs & Filters
- Inactive: Background `#FFFFFF`, border `1px solid #CBD5E1`, radius `rounded-xl`, text `#0F172A`, placeholder `#94A3B8`.
- Focus: Border `1px solid #0EA5E9`, outer ring of `3px rgba(14, 165, 233, 0.15)`.
- Checkboxes & Radios: Solid `#1E3A8A` when checked, subtle `rounded-md` on checkboxes and circular on radios.

### Specification Tables
- Alternating row styling using `#FFFFFF` and `#F8FAFC`.
- Left-hand attribute titles in `#475569` (`body-sm`), right-hand values in `#0F172A` (`body-md` SemiBold) for rapid scanning.
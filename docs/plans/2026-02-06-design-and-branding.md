# Supportable — Design & Branding Guidelines

## Design Philosophy

Dark-first, colorful, clean. A professional AI workspace that feels modern and alive — not sterile. Inspired by [OpenClaw.ai](https://openclaw.ai): bold accent colors on deep dark backgrounds, generous spacing, and typography that breathes.

**Core Principles:**
- **Dark-first**: Dark mode is the default and primary experience
- **Colorful with purpose**: Each color has a semantic role — never decorative
- **Clean and spacious**: Generous whitespace, minimal visual clutter
- **Consistent**: Every component follows the same spacing, radius, and color rules
- **Accessible**: High contrast text, clear focus states, readable at all sizes

---

## Color Palette

### Backgrounds & Surfaces

| Token | HSL | Hex | Usage |
|-------|-----|-----|-------|
| `--background` | `hsl(222 47% 7%)` | `#0a0f1a` | Page background |
| `--surface` | `hsl(220 26% 12%)` | `#111827` | Cards, panels, sidebar |
| `--elevated` | `hsl(217 22% 17%)` | `#1e293b` | Hover states, raised panels, dropdowns |
| `--overlay` | `hsl(222 47% 5%)` | `#070b14` | Modal overlays, backdrops |

### Primary & Accent Colors

| Token | HSL | Hex | Usage |
|-------|-----|-----|-------|
| `--primary` | `hsl(239 84% 67%)` | `#6366f1` | Primary buttons, active nav, links, focus rings |
| `--primary-hover` | `hsl(239 84% 57%)` | `#4f46e5` | Primary button hover |
| `--primary-glow` | `hsla(239 84% 67% / 0.25)` | — | Subtle glow on primary actions |
| `--secondary` | `hsl(192 91% 43%)` | `#06b6d4` | Agent activity, tool invocations, streaming indicators |
| `--secondary-hover` | `hsl(192 91% 36%)` | `#0891b2` | Secondary hover |
| `--accent` | `hsl(347 77% 60%)` | `#f43f5e` | Destructive actions, upgrade CTAs, alerts |
| `--accent-hover` | `hsl(347 77% 50%)` | `#e11d48` | Accent hover |

### Semantic Colors

| Token | HSL | Hex | Usage |
|-------|-----|-----|-------|
| `--success` | `hsl(160 84% 39%)` | `#10b981` | Connected, ready, passing, online |
| `--warning` | `hsl(38 92% 50%)` | `#f59e0b` | Indexing, pending, processing |
| `--error` | `hsl(0 84% 60%)` | `#ef4444` | Failed, error states, validation |
| `--info` | `hsl(217 91% 60%)` | `#3b82f6` | Informational badges, tips |

### Text Colors

| Token | HSL | Hex | Usage |
|-------|-----|-----|-------|
| `--text-primary` | `hsl(225 33% 97%)` | `#f0f4ff` | Headings, body text, high emphasis |
| `--text-secondary` | `hsl(222 13% 61%)` | `#8892b0` | Supporting text, descriptions |
| `--text-muted` | `hsl(215 16% 37%)` | `#475569` | Disabled text, timestamps, placeholders |
| `--text-on-primary` | `hsl(0 0% 100%)` | `#ffffff` | Text on primary-colored backgrounds |

### Border Colors

| Token | Value | Usage |
|-------|-------|-------|
| `--border-subtle` | `rgba(136, 146, 176, 0.15)` | Default panel/card borders |
| `--border-medium` | `rgba(136, 146, 176, 0.25)` | Input borders, dividers |
| `--border-accent` | `rgba(99, 102, 241, 0.4)` | Focus borders, active states |
| `--border-strong` | `rgba(136, 146, 176, 0.4)` | Emphasized dividers |

### Chart Colors (Data Visualization)

| Token | Hex | Usage |
|-------|-----|-------|
| `--chart-1` | `#6366f1` | Primary data series (indigo) |
| `--chart-2` | `#06b6d4` | Secondary data series (cyan) |
| `--chart-3` | `#10b981` | Tertiary data series (emerald) |
| `--chart-4` | `#f59e0b` | Quaternary data series (amber) |
| `--chart-5` | `#f43f5e` | Quinary data series (rose) |

---

## Light Mode

Light mode is supported but secondary. The color system inverts:

| Token | Light Mode Value |
|-------|-----------------|
| `--background` | `hsl(0 0% 100%)` — White |
| `--surface` | `hsl(210 20% 98%)` — Off-white |
| `--elevated` | `hsl(210 20% 95%)` — Light gray |
| `--text-primary` | `hsl(222 47% 7%)` — Deep navy |
| `--text-secondary` | `hsl(215 16% 47%)` — Medium gray |
| `--text-muted` | `hsl(215 16% 65%)` — Light gray |
| `--border-subtle` | `rgba(0, 0, 0, 0.08)` |
| `--border-medium` | `rgba(0, 0, 0, 0.12)` |

Primary, secondary, accent, and semantic colors remain the same in both modes.

---

## Typography

### Font Stack

```
--font-sans: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif,
  'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji';

--font-mono: 'JetBrains Mono', 'SF Mono', 'Fira Code', ui-monospace, monospace;
```

### Type Scale

| Role | Size | Weight | Tracking | Usage |
|------|------|--------|----------|-------|
| Display | `2.25rem` (36px) | 700 | `-0.02em` | Hero headings, landing page |
| H1 | `1.5rem` (24px) | 600 | `-0.015em` | Page titles |
| H2 | `1.25rem` (20px) | 600 | `-0.01em` | Section headings |
| H3 | `1rem` (16px) | 600 | `normal` | Card titles, subsections |
| Body | `0.875rem` (14px) | 400 | `normal` | Default text |
| Small | `0.75rem` (12px) | 400 | `normal` | Labels, captions, timestamps |
| Code | `0.8125rem` (13px) | 400 | `normal` | Inline code, tool output, SQL |

### Line Heights

| Context | Line Height |
|---------|-------------|
| Headings | `1.2` |
| Body text | `1.6` |
| UI labels | `1.4` |
| Code blocks | `1.7` |

---

## Spacing System

Base unit: `4px` (Tailwind default). Use Tailwind spacing utilities consistently.

| Context | Value | Tailwind |
|---------|-------|----------|
| Tight inner padding | 8px | `p-2` |
| Standard inner padding | 12px–16px | `p-3` / `p-4` |
| Card padding | 20px–24px | `p-5` / `p-6` |
| Section gaps | 24px–32px | `gap-6` / `gap-8` |
| Page margins | 24px–32px | `px-6` / `px-8` |
| Between cards | 16px | `gap-4` |
| Between form fields | 16px–20px | `space-y-4` / `space-y-5` |

---

## Border Radius

| Context | Value | Tailwind |
|---------|-------|----------|
| Buttons, inputs | `0.5rem` (8px) | `rounded-lg` |
| Cards, panels | `0.75rem` (12px) | `rounded-xl` |
| Badges, pills | `9999px` | `rounded-full` |
| Avatars | `9999px` | `rounded-full` |
| Modals, dialogs | `1rem` (16px) | `rounded-2xl` |
| Small elements (chips) | `0.375rem` (6px) | `rounded-md` |

---

## Shadows & Elevation

Shadows are minimal on dark backgrounds. Use border + subtle elevation instead.

| Level | CSS | Usage |
|-------|-----|-------|
| None | — | Default cards on surface |
| Subtle | `0 1px 2px rgba(0,0,0,0.3)` | Dropdowns, popovers |
| Medium | `0 4px 12px rgba(0,0,0,0.4)` | Modals, floating panels |
| Glow | `0 0 20px var(--primary-glow)` | Primary action emphasis |

---

## Component Styling Guide

### Buttons

**Primary:**
```
bg-primary text-white rounded-lg px-4 py-2 text-sm font-medium
hover:bg-primary-hover
focus-visible:ring-2 focus-visible:ring-primary/50 focus-visible:ring-offset-2 focus-visible:ring-offset-background
transition-all duration-200
```

**Secondary (outline):**
```
border border-border-medium text-text-primary rounded-lg px-4 py-2 text-sm font-medium
bg-transparent hover:bg-elevated
transition-all duration-200
```

**Ghost:**
```
text-text-secondary rounded-lg px-4 py-2 text-sm font-medium
hover:bg-elevated hover:text-text-primary
transition-all duration-200
```

**Destructive:**
```
bg-accent text-white rounded-lg px-4 py-2 text-sm font-medium
hover:bg-accent-hover
transition-all duration-200
```

### Cards

```
bg-surface border border-border-subtle rounded-xl p-6
```

Elevated card (hover or active):
```
bg-elevated border border-border-medium rounded-xl p-6
```

### Inputs

```
bg-background border border-border-medium rounded-lg px-3 py-2 text-sm text-text-primary
placeholder:text-text-muted
focus:border-primary focus:ring-2 focus:ring-primary/25
transition-all duration-200
```

### Sidebar

```
bg-surface border-r border-border-subtle w-64
```

Active nav item:
```
bg-primary/10 text-primary border-l-2 border-primary
```

Inactive nav item:
```
text-text-secondary hover:text-text-primary hover:bg-elevated
```

### Chat Messages

**User message:**
```
bg-primary/10 border border-primary/20 rounded-xl p-4 ml-12
```

**Assistant message:**
```
bg-surface border border-border-subtle rounded-xl p-4 mr-12
```

**Tool invocation indicator:**
```
bg-secondary/10 border border-secondary/20 rounded-lg px-3 py-2 text-sm text-secondary
```

### Context Panel (Right Side)

```
bg-surface border-l border-border-subtle
```

Content tabs:
```
text-text-secondary border-b border-border-subtle
active: text-primary border-b-2 border-primary
```

### Status Badges

| Status | Style |
|--------|-------|
| Ready / Connected | `bg-success/15 text-success border border-success/25 rounded-full px-2.5 py-0.5 text-xs` |
| Indexing / Pending | `bg-warning/15 text-warning border border-warning/25 rounded-full px-2.5 py-0.5 text-xs` |
| Failed / Error | `bg-error/15 text-error border border-error/25 rounded-full px-2.5 py-0.5 text-xs` |
| Info | `bg-info/15 text-info border border-info/25 rounded-full px-2.5 py-0.5 text-xs` |

---

## Iconography

**Library:** Lucide Vue Next (already installed)

**Sizes:**
| Context | Size | Tailwind |
|---------|------|----------|
| Inline (buttons, nav) | 16px | `size-4` |
| Standard | 20px | `size-5` |
| Feature icons | 24px | `size-6` |
| Empty states | 48px | `size-12` |

**Style:** Stroke-based, 1.5px stroke width (Lucide default). Use `text-text-secondary` for default, `text-primary` for active/emphasis.

---

## Animation & Transitions

| Type | Duration | Easing | Usage |
|------|----------|--------|-------|
| Hover states | `150ms` | `ease-out` | Buttons, links, nav items |
| Color changes | `200ms` | `ease-out` | Focus, active states |
| Panel transitions | `300ms` | `ease-in-out` | Sidebar collapse, panel show/hide |
| Streaming indicator | `1.5s` | `ease-in-out infinite` | Pulsing dot while agent is working |
| Skeleton loading | `2s` | `ease-in-out infinite` | Placeholder content shimmer |

**Streaming/thinking indicator:**
Three pulsing dots in `--secondary` color, staggered animation.

**Skeleton loading:**
```
bg-elevated animate-pulse rounded-md
```

---

## Workspace Layout Specifications

### Three-Panel Layout

```
┌──────────┬──────────────────────────┬────────────────┐
│          │                          │                │
│ Sidebar  │     Chat (Center)        │  Context Panel │
│  256px   │     flex-1 (fluid)       │    384px       │
│  fixed   │     min-w: 480px         │  collapsible   │
│          │                          │                │
└──────────┴──────────────────────────┴────────────────┘
```

| Panel | Width | Behavior |
|-------|-------|----------|
| Left Sidebar | 256px (`w-64`) | Collapsible to 48px icon-only on desktop, drawer on mobile |
| Center Chat | Fluid (`flex-1`, min 480px) | Always visible, grows to fill |
| Right Context | 384px (`w-96`) | Collapsible, hidden by default on mobile, overlay on tablet |

### Responsive Breakpoints

| Breakpoint | Layout |
|------------|--------|
| < 768px (mobile) | Single panel — chat only. Sidebar = drawer. Context = overlay. |
| 768–1024px (tablet) | Two panels — sidebar + chat. Context = overlay. |
| > 1024px (desktop) | Full three-panel layout. |
| > 1440px (wide) | Three panels with wider center chat area. |

---

## Brand Identity

### Logo

Supportable uses a wordmark. Clean, modern, set in the sans-serif font at `font-weight: 600`. The "S" can optionally be rendered in `--primary` (Electric Indigo) for visual identity.

### Voice & Tone

- **Professional but approachable** — not corporate, not casual
- **Concise** — short labels, clear descriptions
- **Helpful** — error messages explain what to do, not just what went wrong
- **Confident** — "Your documents are indexed" not "Your documents should be indexed"

### Empty States

Every empty state should:
1. Show a relevant Lucide icon at `size-12` in `text-text-muted`
2. A heading explaining what will appear here
3. A single call-to-action button in `--primary`
4. No more than 2 lines of supporting text

Example:
```
[Icon: MessageSquare, size-12, text-text-muted]
"No conversations yet"
"Start a conversation with an agent to get insights from your data."
[Button: "New Conversation" (primary)]
```

---

## Reference

- **Design Inspiration:** [OpenClaw.ai](https://openclaw.ai) — dark backgrounds, bold accents, generous spacing
- **Component Library:** Reka UI (headless primitives) + custom styling
- **Icon Library:** Lucide Vue Next
- **CSS Framework:** Tailwind CSS v4 with CSS custom properties
- **Variant Management:** Class Variance Authority (CVA)
- **Class Merging:** clsx + tailwind-merge via `cn()` utility

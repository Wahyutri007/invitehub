---
name: Invite Hub
description: An elegant invitation atelier for personal celebrations.
colors:
  plum: "#4B2A3D"
  ink: "#2B2028"
  ivory: "#FAF8F5"
  paper: "#FFFFFF"
  champagne: "#B69A79"
  rose-stone: "#EEE5E8"
  muted-ink: "#766870"
  line: "#E1D9DC"
typography:
  display:
    fontFamily: "Hub Serif, Georgia, serif"
    fontSize: "clamp(48px, 4.4vw, 66px)"
    fontWeight: 400
    lineHeight: 1.14
    letterSpacing: "-.025em"
  body:
    fontFamily: "Hub Sans, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.7
  button:
    fontFamily: "Hub Sans, sans-serif"
    fontSize: "14px"
    fontWeight: 500
    lineHeight: 1.5
rounded:
  control: "4px"
spacing:
  section: "88px"
  button-block: "12px"
  button-inline: "23px"
components:
  button-primary:
    backgroundColor: "{colors.plum}"
    textColor: "{colors.ivory}"
    typography: "{typography.button}"
    rounded: "{rounded.control}"
    padding: "12px 23px"
  button-outline:
    backgroundColor: "transparent"
    textColor: "{colors.plum}"
    rounded: "{rounded.control}"
---

# Invite Hub public identity

## Overview

The user's priority is an elegant, expensive impression, refined further to feel natural rather than generated. Keep the plum/ivory identity, local serif typography and custom monogram. Plain Indonesian, a rectangular photograph, upright product previews and flat sections carry the page. Avoid repeated poetic slogans, decorative seals and formulaic feature cards.

## Colors

| Token | Value | Purpose |
| --- | --- | --- |
| Plum | #4B2A3D | Primary actions, active filters and selected details |
| Ink | #2B2028 | Headings and body text |
| Ivory | #FAF8F5 | Main canvas |
| Paper | #FFFFFF | Invitation and catalog surfaces |
| Champagne | #B69A79 | Monogram and decorative rules; not small body text |
| Rose stone | #EEE5E8 | Quiet supporting surfaces |
| Muted ink | #766870 | Secondary copy |

## Typography

Local Playfair Display (Hub Serif) for editorial headings, local Hanken Grotesk (Hub Sans) for body and controls. Desktop body 16px, hero up to 66px; mobile hero 36–54px across narrow and wide phones. Keep generous line height and restrained negative tracking on headings. Phone search inputs and event selectors use 16px to avoid automatic focus zoom.

## Layout

Content aligns to a 1280px frame, with 22px mobile edges and 18px on screens below 370px. Headlines are short, with one clear action nearby.

Hero: a direct invitation headline, rectangular example photography and a compact working preview beside it, stacked below on smaller screens. Place the full design catalog directly after the hero and event links. Combine practical features and the four-step process into one section. Follow with configured Syar'i content, dynamic pricing, FAQ and a short registration prompt.

## Elevation & Depth

Use flat sections with light rules where needed. Soft shadows belong only to original catalog preview artwork. Keep hero media upright and avoid floating paper, tilted cards and dark promotional panels.

## Shapes

Keep the invitation arch only within the IH monogram. Hero photographs are rectangular. Controls and catalog surfaces use restrained 4px corners.

## Components

- Public home and /design share the same monogram, navigation, footer, tokens and focus states.
- Catalog category names and full homepage results remain intact; original theme preview art is preserved.
- Pricing keeps actual package values and discounts and routes signed-in users to billing.
- Navigation has a mobile menu, Escape close and focus return. All content and navigation remain available without JavaScript.
- Native details/summary for FAQ. No autoplay, fabricated statistics or fake testimonials.
- One short entry motion only, disabled by prefers-reduced-motion. Use inline SVG icons with a common stroke.

## Do's and Don'ts

Use this identity on public marketing surfaces. Preserve original invitation artwork, real package data, and configured Syar'i and advertising content. Keep champagne decorative; use the darker ink for small text. Avoid decorative gold gradients and invented customer claims. Authentication, admin branding records and invitation themes retain their own presentation.

## User workspace

The signed-in user area uses the same plum, ivory and IH monogram with Hub Sans for headings and controls. A quiet white top navigation leads to invitations, design selection and the account package. Content editing uses ordinary forms and seven sections: content, events, photos/music, components, gifts, guests and sharing. Keep template artwork inside the actual preview; do not expose canvas decoration tools in this workflow.

At desktop widths, the content form sits beside a narrow live invitation preview. On phones, forms use one column and the preview opens through a clearly labeled link. Section navigation scrolls horizontally. Saving is explicit, validation retains entered values, and content changes trigger an unsaved-state notice. Guest links and publication controls distinguish a draft from an invitation guests can open.

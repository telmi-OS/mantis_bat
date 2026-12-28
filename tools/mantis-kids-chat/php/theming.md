# Theme contract

Themes change presentation only. The default theme is `mantis`; future themes reuse the same semantic HTML, controls and interaction logic.

## Files and selection

- `public/assets/css/tokens.css`: shared semantic tokens and default values.
- `public/assets/themes/mantis.css`: default mascot-inspired palette.
- Future `public/assets/themes/<id>.css`: local token overrides and optional decorative styling scoped under `[data-theme="<id>"]`.
- Component CSS consumes tokens; it does not embed theme-specific colors or image URLs.
- Theme metadata lives in a server-side allowlist: ID, localized name, CSS asset and optional local artwork. Never construct asset paths from arbitrary request parameters.

Set `<html lang="de" data-theme="mantis">` (or `lang="en"`). Load token CSS, the allowlisted theme stylesheet, then component CSS. Store the preference locally and apply it before the first paint. Unsupported IDs fall back to `mantis`. Keep theme preference independent of chat keys and account recovery.

## Semantic tokens

Use surface, text, accent, focus, border, incoming/outgoing message, danger and success tokens. Centralize typography, spacing, radii, shadows and touch-target size too. The initial token file defines the contract; extend it when actual components need additional shared values.

Do not communicate delivery, errors, revocation or recording state through color alone. Themes must preserve readable text, visible keyboard focus, large touch targets, responsive layouts and reduced-motion preferences. Validate each theme against the actual screens; token values alone do not establish accessibility conformance.

## Branding and assets

Use the supplied Mantis mascot as the source for local app artwork, favicon and PWA icons. Produce dedicated normal and maskable icons with appropriate safe areas; do not assume one crop fits every use. The supplied artwork is included with the app icons.

Always retain the product name **Mantis Kids Chat**, company attribution **teleport AI Solutions Ltd**, **Powered by telmi OS**, and legal links to `https://teleport-ai.com` across themes. Use system fonts initially. Bundle any later font files and their licenses locally. Themes must never inject scripts, remote assets or change permission/approval behavior.

## Screens to validate for every theme

Parent verification and contact controls; child enrollment; conversation list; empty chat; incoming/outgoing bubbles; emoji picker; voice recording/preview/playback; pairing and profile; offline/reconnecting; pending/delivered/expired message states; blocked/revoked contact; settings and PWA installation help. All UI strings come from German/English translation dictionaries, independent of themes.

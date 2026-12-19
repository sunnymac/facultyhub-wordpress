# 0.9.7-beta — Visual Template Library

- Added visual radio-card template galleries for desktop/tablet and mobile, fictional previews using the public renderer, and navigation shortcuts.
- Added Modern Academic, Professional Sidebar, Minimal Academic CV and Compact Accordion to full profiles and Quick View; two additional directory cards.
- Added optional portrait, header, qualification layout, tags, section layout, initials, highlight, and print controls.
- Preserved experience and publication logic, storage schema, current template choices and privacy rules.
- See `docs/VISUAL_0.9.7.md` for instructions and limitations.

# 0.9.6-beta — Faculty Display Settings

- One compact global permission and three-view field matrix, one save action; department and individual exceptions remain privacy restrictions.
- Explicit publication mode, clear warning for restricted/basic mode, recommended field selection, optional per-view order controls and automatic full profile mode.
- Device-specific templates, member preview and actionable missing-field diagnostics with direct experience review link.
- Legacy preset editor moved to a separate advanced screen; replaces comma-separated field keys with ordered field checkboxes. Historical presets retained; shortcode registration is disabled in this production branch.
- Existing privacy rules, verification hashes, metadata, roster, schema 2 and URLs unchanged. No data migration; no automatic widening of publication.
- See `docs/DISPLAY_0.9.6.md`.

# 0.9.5-beta — Unified Visibility Manager

- Single global and selected-department permission matrix with explicit Allow / Hide / Follow global choices and live explanations.
- Faculty-specific diagnostic shows saved privacy, Design Studio selection and experience verification.
- Explicit confirmation for removing restrictions, incomplete/stale form protection and unchanged data schema.
- See `docs/VISIBILITY_0.9.5.md`.

# 0.9.4-beta — Profile display and responsive templates

- Live mapped directory now has independent card, quick-view and full-profile display controls.
- Desktop/tablet and mobile templates selected separately.
- Highest qualification, full academic portfolio, expanded-public-data opt-in, per-profile experience verification and possible-overlap warnings.
- Modal header/footer remain visible while content scrolls. Schema 2 and existing data/mappings unchanged.
- See `docs/PROFILE_DESIGN_0.9.4.md` for the upgrade and test limitations.

# Changelog

## 0.9.3-beta.1 — single directory

Retired source paths redirect to the main directory and preselect the matching view. No schema change.

## 0.9.3-beta — reviewed directory

Confirmed publishing for approved batches, dedicated source views, scoped profile links, restricted field projection, page REST redaction, targeted cache purge and original listing recovery. See docs/DIRECTORY.md.

## 0.9.2-beta.1 — Elementor preview compatibility

Keep the early access check and render the private page after Elementor registers its body classes. No database or public route changes.

## 0.9.2-beta — restricted administrator evaluation

PHP 7.4 syntax compatibility, private migration staging, confirmed draft import, scoped rollback, review evidence, search and filters, keyboard dialog, compact heading and no public routes. See docs/RESTRICTED_REVIEW.md.


## 0.9.1-beta — 18 December 2026

Restricted profile shells and publication states, fixed block-theme rendering, clamped continuous calendar months, added schema 2 preset upgrades, scoped choice fields, DataCite, bulk history, responsive previews, paginated directories, dated experience reports, Excel interchange and local WordPress and Chromium checks. On-leave profiles now remain private. See docs/FEATURE_STATUS.md for open requirements.


## 0.9.0-beta — initial staging build

Added private faculty and research records, admin screens, taxonomy management, experience calculation, global/department/individual visibility, presets, 12 visual variants, public profile links and dialogs, scoped ordering, basic bulk preview and undo, basic custom fields, Crossref/ORCID draft imports, CSV reports/import, demo records, editor adapters and handoff documentation.

Standalone experience and visibility tests and syntax checks passed. WordPress/runtime/browser verification pending. See docs/FEATURE_STATUS.md for incomplete SRS features and docs/TESTING.md for release gates. No stable release claim.

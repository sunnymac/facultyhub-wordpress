# FacultyHub

### Faculty Management & Academic Portfolio for WordPress

*One Platform. Every Faculty. Endless Possibilities.*

[![Version](https://img.shields.io/badge/version-0.9.7--beta-blue)](CHANGELOG.md) [![WordPress](https://img.shields.io/badge/WordPress-declared%206.6.2%2B-21759b)](docs/TESTING.md) [![PHP](https://img.shields.io/badge/PHP-declared%207.4.33%2B-777bb4)](docs/TESTING.md) [![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green)](LICENSE)

Developed by [Sanjay Makwana](https://github.com/sunnymac).

FacultyHub helps institutions manage reviewed academic profiles in one place and present them through a responsive directory, quick-view dialogs and individual academic portfolios. It stores records using WordPress posts, metadata and taxonomies, with administrative controls for privacy and presentation. Its goals are reusable institutional deployment, consistent profile updates, transparent experience calculations and data-preserving upgrades.

> **Beta status:** 0.9.7-beta. This is the reviewed, mapped-directory branch. It is not a fully certified general-purpose stable release. The compatibility minima are declared in the plugin header, not a claim that every intervening or current runtime has been tested. A maintained PHP/WordPress stack is recommended. See [testing](docs/TESTING.md) and [limitations](docs/FEATURE_MATRIX.md).

## Visual tour

All previews below are renderer-generated fixtures with fictional content and placeholder portraits, not screenshots of an institution or its administration.

![Modern academic full profile with fictional fixture](docs/images/portfolio-desktop.png)

| Mobile portfolio | Directory card |
| --- | --- |
| ![Fictional accordion profile](docs/images/portfolio-mobile.png) | ![Fictional directory card](docs/images/directory-card.png) |

## Features in this branch

- Administrator-managed faculty identities, employment status, qualifications, subjects, interests, professional links and custom fields; department, designation and group taxonomies.
- Dated experience and approximate opening balances with daily accrual, interval merging, six display formats, explicit public verification and highest-qualification detection/override.
- Unified Design Studio field matrix, global/department/person privacy denies, three independent view field selections, missing-field diagnostics and unsaved preview.
- Six directory card templates and eight each for quick view and full profile; independently selectable desktop/tablet and mobile templates, device-specific columns and visual thumbnails with fictional data.
- Academic portfolio, sidebar, minimal CV and accordion, qualification timeline, tags, portrait/header controls, academic link initials and optional print dialog.
- Reviewed batch mapping onto dedicated WordPress pages, visible-field search, department and collection filters, leadership filter, keyboard-friendly quick view and member URLs.
- Shared research works and manually reviewed Crossref, DataCite and ORCID draft imports; other academic records, custom fields, CSV/XLSX profile import and report export, basic institutional reports, audit and bulk edits with bounded undo.
- Department/group ordering and saved legacy presets exist in administrative code; the mapped public directory uses reviewed source order, not legacy preset ordering. Elementor/theme header and footer coexistence is supported by the mapped renderer; the historical Elementor widget, Gutenberg block, public display REST endpoint and shortcodes are **not registered** in this branch.

## Requirements

WordPress 6.6.2+ and PHP 7.4.33+ are declared minimums. Prefer a currently maintained PHP release; the latest local checks used PHP 8.4.24. WordPress database and administrator access are required. ZIP and SimpleXML are needed for XLSX; CSV is available without them. JavaScript enables filters, dialogs and previews. No paid plugin is required. External metadata lookup is optional and requires outbound HTTPS and provider availability. [Integration details](docs/INTEGRATIONS.md).

## Installation and quick start

1. Back up the database and plugin directory; use a disposable or staging WordPress installation first.
2. Download [FacultyHub-0.9.7-beta-WordPress.zip](https://github.com/sunnymac/facultyhub-wordpress/releases/download/v0.9.7-beta/FacultyHub-0.9.7-beta-WordPress.zip) from Releases. In WordPress, use Plugins → Add New Plugin → Upload Plugin → Install Now → Activate.
3. Fresh activation creates configuration/schema options, not faculty records. Create a dedicated published directory page (not your front page). Do not place unrelated content there.
4. This beta requires a reviewed JSON batch and source-page mapping before public display. See [migration guide](docs/MIGRATION_GUIDE.md) for a fictional example; ordinary manual records and the legacy demo generator alone do not create a public roster.
5. Under FacultyHub → Migration review validate the batch, confirm the import, review the private preview and provenance. Use Directory publishing to select the main page and publish the approved roster. Verify anonymous access before use.
6. Edit reviewed records, verify experience, choose approved public fields and visual templates in Design Studio. Inspect a profile, save settings and clear relevant caches.
7. To upgrade, replace the existing plugin with the new installer; do not uninstall, reimport or overwrite site data. See [release process](docs/RELEASE_PROCESS.md).

## Architecture

`facultyhub.php` registers the WordPress lifecycle; `includes/Core.php` owns storage and capabilities. `Faculty`, `Experience`, `Visibility` and `Research` handle data and policy. `Review` and `Directory` control reviewed publishing; `DirectoryDesign` renders the filtered responsive directory. Admin/Data/Workbook handle administrative operations. Historical shortcode functions remain unregistered. No custom database tables.

## Documentation

| Guide | Details |
|---|---|
| [Project context](docs/PROJECT_CONTEXT.md) · [Requirements](docs/REQUIREMENTS.md) · [Feature matrix](docs/FEATURE_MATRIX.md) | Current scope and boundaries |
| [User manual](docs/USER_MANUAL.md) · [Migration](docs/MIGRATION_GUIDE.md) · [Troubleshooting](docs/TROUBLESHOOTING.md) | Administrator workflows |
| [Architecture](docs/ARCHITECTURE.md) · [Schema](docs/DATABASE_SCHEMA.md) · [Data dictionary](docs/DATA_DICTIONARY.md) | Internal storage and modules |
| [Developer guide](docs/DEVELOPER_GUIDE.md) · [API](docs/API_REFERENCE.md) · [Hooks](docs/HOOKS_REFERENCE.md) · [Shortcodes](docs/SHORTCODES.md) | Extension contracts and disabled endpoints |
| [Design system](docs/DESIGN_SYSTEM.md) · [Experience engine](docs/EXPERIENCE_ENGINE.md) · [Visibility rules](docs/VISIBILITY_RULES.md) | Renderers and privacy |
| [Integrations](docs/INTEGRATIONS.md) · [Testing](docs/TESTING.md) · [Release process](docs/RELEASE_PROCESS.md) | Validation and packaging |
| [AI handoff](docs/AI_HANDOFF.md) · [AGENTS.md](AGENTS.md) · [Roadmap](docs/ROADMAP.md) | Future maintainers |

## Known limitations and roadmap

General-purpose one-click publishing and self-service faculty onboarding, reactivating shortcode/Elementor/block integrations with equivalent privacy guarantees, portable full backups, advanced analytics, localization, accessibility audits and a full supported-runtime matrix remain work. New staff and page remapping require a reviewed workflow. The published mapped branch is not identical to earlier development builds. See [Roadmap](docs/ROADMAP.md).

## Contributions, security and license

Read [CONTRIBUTING.md](CONTRIBUTING.md), [SECURITY.md](SECURITY.md) and [CHANGELOG.md](CHANGELOG.md). Never attach actual faculty data, database dumps, credentials or private screenshots to issues or pull requests. Report vulnerabilities privately. Licensed under [GPL-2.0-or-later](LICENSE). If FacultyHub helps your institution, please consider starring the repository and contributing improvements.

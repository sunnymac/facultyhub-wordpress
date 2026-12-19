# Database schema — version 2

Uses WordPress existing prefixed posts, postmeta, terms, term_taxonomy, term_relationships and options tables; no custom tables. Private CPTs `fh_faculty` and `fh_work` are not publicly queryable or REST/export enabled. Taxonomies `fh_department`, `fh_designation`, `fh_group` are nonpublic and admin-managed. `fh_schema` is 2; `migrate()` merges preset defaults and keeps `fh_config_v1_backup` for earlier schema. `fh_upgrading` is an option lock. Activation only migrates/initializes config; it does not seed faculty. Ordinary uninstall intentionally retains all records.

| Option | Purpose |
|---|---|
| `fh_config` | hidden field keys, presets, custom definitions, department scopes, order lists, ranks |
| `fh_directory` | main page ID, approved member IDs, per-page member order and checks |
| `fh_directory_design` | live design, expanded mode, format, device templates, fields, visual options |
| `fh_review_page`, `fh_review_batch` | private preview page and reviewed batch token |
| `fh_review_busy`, `fh_directory_lock` | import/publication operation locks |
| `fh_audit` | bounded 100-event audit log |
| `fh_last_bulk`, `fh_bulk_stack` | most recent and bounded earlier undo batches |
| `fh_bulk_{user}`, `fh_import_{user}`, `fh_review_{user}` | temporary validated previews (transients) |

See [data dictionary](DATA_DICTIONARY.md) for post meta. Add new keys with backward-compatible defaults; never drop old keys by default. Update schema version only for real storage migrations, use idempotent logic and an explicit restore plan. No cross-record DB transaction or concurrency guarantee. Verify before/after IDs, membership, meta, verification hash and options on a clone.

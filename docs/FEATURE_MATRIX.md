# Feature matrix — active 0.9.7-beta

| Feature | Status / limitation |
|---|---|
| Faculty CRUD, roles, taxonomies, academic fields | Admin-managed; public requires mapped approved roster |
| Highest qualification, dated experience, opening balance, formats | Implemented; estimated history and explicit verification |
| Global/department/person field visibility, diagnostics | Implemented; manual free-text/media review still needed |
| Field selection for three views, device templates, gallery/preview | Implemented, 6/8/8 templates; tablet shares desktop |
| Directory search, filters, popup, individual page | Implemented on mapped pages; client-side roster, no server pagination in live renderer |
| Department/group ordering and ranks | Admin/legacy code; mapped directory uses imported source order |
| Saved presets | Legacy retained; not live mapped design |
| Research works, academic records, Crossref/DataCite/ORCID | Draft import and manual approval; live providers not reverified |
| Custom fields | Typed, scope/public flags; no protected file store |
| Reports and CSV/XLSX | Basic reports and restricted workbook, not full backup or advanced analytics |
| Bulk edit and undo | Bounded, not transactional or concurrent durable jobs |
| Elementor/theme integration | Mapped rendering coexists with theme; historical widget/block/shortcodes/REST disabled |
| Optional fictional demos | Admin generator and sample previews; demo generator alone not public mapping |
| Mapped migration/recovery | Reviewed JSON batch and page mapping; roster additions not automatic |
| Institution-independent install | No bundled roster or specific page ID; manual mapping onboarding needed |
| Internationalization, accessible audit, full runtime matrix, WP.org listing | Not certified/unfinished |

See ROADMAP.md. Do not claim 1.0 stable until release gates and implementation gaps are addressed.

# Data dictionary

| Meta | Stored shape |
|---|---|
| `_fh_profile` | status, photo attachment ID, qualification, email, phone, bio, subjects, interests, orcid, scholar, scopus, wos, researchgate, website, cv, employee, joining, leaving, responsibilities |
| `_fh_period` | list of category/start/end/employer; ISO dates; end exclusive; blank ongoing |
| `_fh_balance` | one per category, asof/years/months/days/accrues; approximate history |
| `_fh_qualification` | list of degree/institution/specialization/year |
| `_fh_academic` | kind/title/year/detail/url list |
| `_fh_custom` | custom definition key → validated value |
| `_fh_hidden` | list of field deny keys |
| `_fh_highest_qualification` | optional administrator override |
| `_fh_experience_verified` | SHA256 fingerprint of current experience inputs, not raw data |
| `_fh_review` | private provenance: source rows, URLs, raw legacy strings, flags, rank, extraction |
| `_fh_review_id`, `_fh_review_batch`, `_fh_review_hash`, `_fh_published_hash` | import identity, review batch and consistency/recovery fingerprints |
| `_fh_review_page` | marker on private preview page |
| `_fh_external_key`, `_fh_demo` | external import key and fictional demo marker |
| `_fh_work` | DOI, type, authors, venue, year, citation, indexing, quartile, url, evidence, quartile_year, source, retrieved, faculty ID list, approved |

Record publication status and employment status are separate. Public eligibility requires published, unpassworded, nonempty title and active/visiting. Employee ID, dates and raw migration evidence are not public fields. Media URLs are not private storage. All person-associated information remains site-local. Limits include 100 repeating rows per kind, 80 balance years, 11 months, 31 days; no DB uniqueness constraint for imported keys/DOIs.

# Troubleshooting

| Issue | Check |
|---|---|
| Empty public directory | Reviewed batch and main mapping exist; member IDs included, published active/visiting, unpassworded; new records not automatically mapped |
| Missing field | Design Studio diagnostics: global/department/person deny, view selection, basic mode, empty value, experience approval |
| Missing total | All experience categories permitted, correct structured period/balance, explicit approval, no overlap mistake |
| Stale value | Site-local date and host/page/query caches; purge relevant cache and signed-out refresh |
| Template unchanged | Save live Design Studio, not legacy presets; check viewport >=768 or <768; theme/CSS caches |
| Invalid member | Only mapped eligible member on that source page allowed |
| Import fails | Check local source page, unique keys, photo references, valid JSON/size, token; XLSX no formula/unsupported features |
| Research fails | Provider/DOI/ORCID validation, HTTP policy and optional token; use manual drafts |
| Upgrade issue | Staging backup, replace same slug, verify schema/records/options; restore affected records only |
| Elementor widget/shortcode absent | Deliberately disabled on mapped branch |

No screenshots or logs with actual personal data in public issues.

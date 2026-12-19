# API reference — enabled contracts

These are internal PHP/WordPress interfaces, not a stable external REST API.

| Interface | Contract |
|---|---|
| `config()`, `set_config($x)` | read/write `fh_config`; invalidate on change |
| `meta($id,$key,$default=[])` | WordPress metadata with default |
| `faculty_exp($id,$category,$asof=null)` | date-aware result via pure experience engine |
| `field_permitted($id,$field,$cfg=null)` | deny-based permission predicate |
| `public_data($post,$format='ym',$cfg=null,$selected=null,$review=false)` | allowlisted projection with eligibility; review only for authorized drafts |
| `directory_display_data($post,$p,$view,$cfg=null)` | mapped branch projection including mode/verification and highest qualification |
| `directory_design()`, `directory_design_clean($raw)` | validated display settings |
| `directory_plan()` | verify current draft review batch and page mapping |
| `directory_experience_verified($id)` | check approval fingerprint |
| `admin-post.php?action=fh_action` | authenticated manage_options + nonce fh_action; generated forms for design, visibility, scopes, presets, ordering, research, custom, bulk/import/export/demo |
| `admin-post.php?action=fh_stage` | authenticated fh_stage nonce; validate/confirm review or rollback |
| `admin-post.php?action=fh_directory` | authenticated nonce bound to plan; explicit publish/restore confirmation |
| `admin-ajax.php?action=fh_live_design_preview` | admin-only nonce-checked unsaved mapped preview |
| `admin-ajax.php?action=fh_preview` | historical preset admin preview |
| mapped main page `?member=<local ID>` | only eligible mapped member; invalid/unavailable 404 |

Legacy `facultyhub/v1/display` route and shortcode functions exist but are not registered. Do not treat internal names as permanent external contracts. Read source for exact payload validation and response shape.

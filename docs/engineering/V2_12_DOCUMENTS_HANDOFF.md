# V2-12 Documents: handoff for review and shared contract

Written by Claude on 2026-12-19. **Not independently reviewed.** Branch `v2/claude/08-timetable`, commit `0150f0d`. Not pushed.

## 1. What is built

- **Migration 046** (`database/migrations/046_documents.sql`): `document`, `document_version`, `document_target`, `document_event`, `document_access`, `document_rule`, `document_rule_change`. It was applied to `baltimoreschool_dev`, and up, down and up again were all checked.
- **One service for every role**: `portal/lib/documents.php`. Do not add a second document service. Parent, Student and Administrator screens call the functions in §3.
- **Teacher**: T-11 Documents (`portal/v2/teacher/documents.php`) and the document page (`document.php`). A teacher can prepare a document for one of their own classes or for chosen students of that class, then change it, send it for review, take it back, and see why it was returned.
- **Principal**: P-12 Documents (`portal/v2/principal/documents.php`) has three tabs: To review, School documents and From the district. The review page (`document.php`) can return with a reason, release, withdraw with a reason, replace the file, and prepare a new version. It also shows who will see the document, a checklist before release, and the history.

## 2. Rules the service enforces

| Rule | Where |
|---|---|
| Teachers prepare only for their own current classes, or for students on those rosters. Principals prepare for their own school. District documents come from an Administrator who holds a grant at every school (`academic_district_granted`). | `document_actor`, `document_admin_actor`, `document_input` |
| A Principal never sees a teacher's draft. A teacher's document is released only after Principal review. | `DOCUMENT_PRINCIPAL_SQL`, `document_staff_open` |
| Families and students see only the **released version**. Later edits make a new version and leave the released one unchanged until the next release. | `released_version_id`; `document_update` |
| Audience "Families of chosen students" always means parents only. | CHECK in 046; `document_input` |
| Access is checked again on every request: when a link ends, a student moves school or the teacher leaves the class, the document disappears. | `document_student_facts`, `document_visible_sql` |
| Two people acting at once: the second gets "Already decided" (409). Nothing is overwritten. | `revision`, `document_assert_revision` |
| Files: size limit; type from file content (finfo), and the extension must match it; a PDF must start with `%PDF-`; random 64-hex storage name; a folder outside the public asset folders, with deny-all; sent only through PHP as an attachment with `nosniff`, `no-store` and a sandbox CSP. | `document_store_file`, `document_send_file` |
| Every change is written to `document_event`. Every family or student view and download is written to `document_access`. | |

## 3. Shared contract for Codex (F-06 Parent, S-08 Student, A-08 Administrator)

All functions are in `portal/lib/documents.php`. A refusal throws `SchoolScopeDenied`. Show it the same way as a missing document.

| Screen | Call | Returns |
|---|---|---|
| S-08 list | `document_list_for_student($db, $studentId)` | Released rows with visibility both or students, newest first: `document_id, version_id, title, doc_type, summary, released_at, file_name, file_bytes, file_mime, school_name` |
| F-06 list | `document_list_for_parent($db, $parentId, ?$childId)` | The same rows, visibility both or parents, for each confirmed child (`school_parent_children`), plus `student_id` and `first_name` |
| F-06/S-08 detail | `document_family_open($db, $userId, ROLE_PARENT\|ROLE_STUDENT, $docId, 'detail')` | One row. The view is logged |
| Download | `$r = document_family_open(..., 'file'); document_send_file($r);` | Streams the file and exits. The download is logged |
| A-08 actor | `document_admin_actor($db, $adminId, $orgId, $lock)` | Actor array, or a refusal without a full district grant |
| A-08 list | `document_district_list($db, $actor)` | All district documents of the organization |
| A-08 write | `document_create($db, $actor, $input, $file, null\|'release')`, `document_update`, `document_release`, `document_withdraw($db,$actor,$id,$revision,$reason)`, `document_replace_file`, `document_new_version` | As for a Principal. District input: `audience='district'`, `schools_all` and `grades_all` ('1' or '0', default '1'), `schools[]`, `grades[]` |
| A-08 rules | `document_rules($db, $org)`, `document_rules_save($db, $adminId, $org, $input)` | Document types, allowed file types and size limit, with an audit row per change |
| Uploads | `document_upload($_FILES['file'] ?? null, $rules)` | A checked upload, or `DocumentInputInvalid` with field ⇒ message |

The HTML helpers in `portal/lib/document_views.php` (form panel, error summary, radio group, file field) can be reused on A-08 if they fit.

## 4. Design extensions (existing components and tokens only)

These were not in the frozen frames. Each one reuses an existing pattern and adds no new tokens:

- radio buttons in the visibility group: the `ui-check` look with a round mark;
- the file field: the native control with the label hidden, a button styled like the secondary button, and the chosen name and size announced in a live region;
- "Already decided" (409): a warning alert above the current page, or, when the document went back to the teacher, the shared empty state with "Back to documents";
- "Prepare a new version" for a withdrawn document: an existing dialog;
- the "Who will see it" reach card: the existing facts list and info alert. It shows real counts or "Not available"; it never puts 0 in place of a missing figure.

## 5. Evidence

- `tests/cli/documents_test.php`: 56 checks (role × audience × visibility, file checks, workflow, reach, limits, versions, withdrawal, ended link, student moved, teacher left the class, history, rules).
- `tools/design/cdp_documents.mjs`: 78/78 authenticated browser checks. Screenshots at 1440 and 390 are in [evidence/v2-12-documents](evidence/v2-12-documents/).
- Also passing: principal_portal 77, teacher_portal 56, route guards 178, shell 142, academic_setup.
- Preview: `php tools/documents_preview_dev.php up`, then sign in as the QA teacher or the QA principal at `/portal/v2/teacher/documents.php` or `/portal/v2/principal/documents.php`. Use `down` to remove everything it added.
- **Not run:** screen readers, real zoom, real devices, Safari and Firefox. The automated checks do not show accessibility conformance.

## 6. Needed before production (institution or operations)

- A storage path outside the web root (`documents.storage`), with backups.
- A virus or malware check on upload. None exists locally.
- Retention and deletion periods (DR-17).
- The official document types and allowed file types. The current values are examples and are shown as examples (`document_rules()['example']`).
- Who confirms district documents is an institutional decision. The code only requires a verified district grant.

# Release history

## 3.0.4 — 2026-12-07

- Guard optional `local_lumen10_prontuario` and `mod_lumen10tcc` cross-plugin calls with `class_exists()` checks and clear localised exceptions when optional integrations are not installed (#9).
- Localise remaining default form values, PDF/ZIP filename prefixes, exception messages and template labels through Moodle's string API (#3).
- Replace unbounded `get_records*` queries over courses, grade items, grades, security holds and privacy erasure sets with memory-efficient Moodle recordsets and bounded projections (#10).

## 3.0.3 — 2026-12-04

- Include GNU GPL v3 and align source headers, documentation and copyright notices with GPL v3 or later.
- Add the module viewed event, record snapshots and view-based completion through `piquetcert_view()`.
- Move listings, personal certificates, policy/holds, transcript entry, revocation, institutional portal and academic record links into Mustache templates.
- Translate interface, form, validation, PDF and JavaScript messages through Moodle language APIs. Complete English translations and retain Brazilian Portuguese.
- Rebuild dashboard and grade calculator JavaScript with Moodle AMD tooling.
- Use English code and schema comments; preserve stored database, profile and document placeholder identifiers for compatibility.
- Document independent installation and optional integrations. Add regression tests for native issuance, view events and translated output.
- Align README version, installation instructions and repository naming with the Marketplace submission.

## 3.0.2

Previous submitted release, build 2026112500.

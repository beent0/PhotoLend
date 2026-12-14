---
commit: (not committed yet)
author: João Bento
date: 2026-12-14
branch: docs/drop-annex-a
tags: [changelog, docs, report]
---

# 046 - Drop Annex A

Back to [[TODO]] · Previous: [[045 - Final report PDF]]

## Summary
The report no longer includes `docs/api.md` as Annex A. It was in English while the rest of the report is in Portuguese, and the group decided it is not needed: section 9 already summarises the API and points to `docs/api.md` in the repository.

## Changed
- `docs/report/report.md`: "Anexo A" section and index entry removed; the references to it (RNF13, section 9) now point to `docs/api.md` in the repository.
- `docs/report/README.md`: the build commands no longer add `../api.md`.
- `docs/report/PhotoLend_JB_MS_YM_Entrega2.pdf` rebuilt: 31 pages (was 49).
- The Google Doc copy of the report had the annex removed too.

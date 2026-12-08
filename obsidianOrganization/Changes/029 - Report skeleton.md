---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: docs/91-report-skeleton
tags: [changelog, docs, report]
---

# 029 - Report skeleton

Back to [[TODO]] · Previous: [[028 - Reject empty and past periods]]

## Summary
Skeleton of the Delivery 2 PDF report in Portuguese, filled from the migrations, models, routes and changelog. The group still has to write the parts marked `TODO`.

## Added
- `docs/report/report.md`: scope, problem analysis, requirements (RF/RN with implementation status), domain model, database model, states, implementation decisions, Web, API, tests and contributions.
- `docs/report/diagrams/er.md`: Mermaid ER diagram generated from the migrations.
- `docs/report/screenshots/.gitkeep` and `docs/report/README.md` (how to build the PDF).

## Changed
- Nothing in the app code, tests, migrations or config.

## Decisions
- Requirement numbering is the one from Delivery 1; the status of each RF/RN is a table column.
- Differences from Delivery 1 are stated in the report: RN03 now requires `end > start` ([[028 - Reject empty and past periods]]), and `emprestimos.manager_id` is an extra relation.
- `reservado`, `levantada` and `concluida` are documented as defined but unused ([[014 - Seed sample data]], [[024 - Pickup creates loan]], [[025 - Register return]]).
- Web, API and contribution sections are placeholders for Manuel and Yuri; no screenshots or numbers were invented.

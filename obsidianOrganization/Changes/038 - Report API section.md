---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-13
branch: docs/59-report-api-section
tags: [changelog, docs, report]
---

# 038 - Report API section

Back to [[TODO]] · Previous: [[037 - Manutencoes API]]

## Summary
Section 9 of the Delivery 2 report (`docs/report/report.md`) now describes the whole API, not only auth, categorias and users.

## Changed
- Section 9: overview (Sanctum token, roles), table of the 8 groups of endpoints with who accesses them and the requirements, the main decisions, one request and response example (`422` when the equipment is not available) and how the API is tested.
- `docs/api.md`: the requirement numbers in the titles of Equipamentos, Reservas and Emprestimos now match the report (RF02, RF03, RF14; RF04, RF05, RF08; RF09).

## Decisions
- Short section with a link to `docs/api.md`, which has the detail of each endpoint.
- No Postman collection: the feature tests in `tests/Feature/Api` and `docs/api.md` cover every endpoint.
- The requirement numbers follow the report table (section 3), not the old titles of `docs/api.md`.

## Still open (group)
- Section 10 of the report only lists auth, categorias and users in the API tests, and the status column of the RF table (section 3) still says "sem API" for several requirements. Update both when the Web is done.
- `routes/api.php` still says RF12 in the comment of `GET /emprestimos`; in the report RF12 is the management dashboard.

---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-14
branch: docs/59-report-api-sync
tags: [changelog, docs, report]
---

# 039 - Report API sync

Back to [[TODO]] · Previous: [[038 - Report API section]]

## Summary
Every part of the Delivery 2 report that mentions the API now matches the code. `docs/api.md` already did and is unchanged.

## Changed
- Section 3: the RF table points to the API endpoint of each requirement (RF02 to RF05, RF08 to RF14). RF02 and RF14 go from "não encontrado" to "parcial"; RNF13 goes to "implementado". The Web part of each row is unchanged.
- Section 7: four API decisions (pointer to section 9, login by email or username with one error message, API Resources, one explicit route per endpoint). The TODO there now only asks for Web decisions.
- Section 10: 35 test files (was 30), and the API tests cover every resource.
- Annex A: `docs/api.md` goes at the end of the PDF. Section 9 and RNF13 point to it; `docs/report/README.md` explains how to add it with pandoc or Google Docs.
- `EquipamentoController` and `ReservaController`: the requirement numbers in the header comments match the report.

## Decisions
- `docs/api.md` is not copied into `report.md`: it is joined when the PDF is built, so there is only one copy to keep up to date.
- Annex A stays in English, with one sentence saying so. The API error messages are in Portuguese.
- `GET /emprestimos` keeps RF12 in its route comment: its `?em_curso=1` and `?atrasados=1` filters give the dashboard data, and section 3 now lists them under RF12. This closes the open point of [[038 - Report API section]].

## Still open (group)
- The Web part of the status column (section 3), when the Web is done.
- RF16 is still not defined (#61).

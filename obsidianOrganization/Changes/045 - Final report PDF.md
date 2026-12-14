---
commit: (not committed yet)
author: João Bento
date: 2026-12-14
branch: docs/58-final-report
tags: [changelog, docs, report]
---

# 045 - Final report PDF

Back to [[TODO]] · Previous: [[044 - Report TODOs]]

## Summary
The Delivery 2 PDF is built from `docs/report/report.md` + `docs/api.md` (Anexo A) and committed as `docs/report/PhotoLend_JB_MS_YM_Entrega2.pdf` (49 pages). It covers what the assignment asks for the PDF: problem analysis, requirements, domain model, database model, main implementation decisions and the contribution of each member.

## Added
- `docs/report/pdf.css`: A4 pages, one numbered section per page, tables with automatic column widths, images at most 15 cm high.
- `docs/report/PhotoLend_JB_MS_YM_Entrega2.pdf`, built with pandoc and a headless Chromium browser (no LaTeX). The command is in `docs/report/README.md`.

## Changed
- Section 8 (Web): the "Rascunho" note is gone; the screenshots are embedded as images (8.6) instead of a list of file names.
- Section 8: equipment is managed from the catalogue (the admin equipment list was removed in [[040 - Web pages for every role]]); success messages are toasts, errors a red banner.
- `screenshots/admin-equipamentos.jpg` retaken: the old one showed the removed list page. It now shows the catalogue as administrador, with «Novo equipamento», «Editar» and «Apagar».
- `docs/api.md`: the 422 examples for a repeated category name and for an invalid user now show the real Portuguese messages.

## Decisions
- The PDF is committed so the group can submit the same file; rebuild it after changing `report.md` or `api.md`.
- Only the admin equipment screenshot was retaken. The others still match the pages, but were taken before the photos and the live filters, so the user catalogue has no photos and still shows the «Pesquisar» button.

---
commit: (not committed yet)
author: João Bento
date: 2026-12-14
branch: docs/138-report-layout-readme
tags: [changelog, docs, report]
---

# 050 - Report layout and Portuguese README

Back to [[TODO]] · Previous: [[049 - Tests use a fake public disk]]

## Summary
The report PDF split tables and left headings or intro lines alone at the bottom of a page, with half-empty pages around the diagrams and screenshots (issue #138). The README was in English and out of date (MySQL 8, no `storage:link`, no demo accounts).

## Changed
- `docs/report/pdf.css`: sections run on without forced page breaks; headings, and a line ending in ":" before a table, list, figure or code block, stay with what follows; table rows never split, tables up to 12 rows stay whole and longer ones repeat their header; screenshots two per row, the two phone captures in the last row; page numbers in the footer; cover block and a two-column index.
- `docs/report/PhotoLend_JB_MS_YM_Entrega2.pdf`: rebuilt (31 to 22 pages).
- `docs/report/README.md`: describes the new `pdf.css`.
- `docs/report/report.md`: section 2 opens with "O sistema regista..." instead of a staged sentence; bold removed from the start of every bullet in section 9 "Decisões" (same edits as the Google Doc).
- `README.md`: rewritten in European Portuguese; adds XAMPP/MariaDB with `DB_SOCKET`, `php artisan storage:link`, the demo accounts, tests on MariaDB, `equipamento_imagens`, Gates and the files in `docs/`.

## Decisions
- No forced page break per section: it left most pages half empty. Keeping headings and short tables with their content gives the same readability with fewer pages.
- The Google Doc copy of the report got the same fixes through the Docs API (column widths, header rows, keep-with-next on headings, page breaks before 5.1 and the second table of section 11).

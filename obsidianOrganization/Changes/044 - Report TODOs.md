---
commit: (not committed yet)
author: João Bento
date: 2026-12-14
branch: docs/56-report-todos
tags: [changelog, docs]
---

# 044 - Report TODOs

Back to [[TODO]] · Previous: [[043 - Report API decisions]]

## Summary
Every `TODO` in `docs/report/report.md` is resolved, for issues #56, #57, #60 and #61. Documentation only; no application code changed.

## Added
- Cover (Universidade dos Açores, course, docente, date, authors) and an index; `--toc` in the pandoc command of `docs/report/README.md`.
- Section 2: "Exemplos de utilização", 3 scenarios with the real flow and state names.
- RF16 (REST API with CRUD over the resources, from the assignment, section 2), with an honest list of which resources have full CRUD in the API.
- `docs/report/diagrams/dominio.md`: Mermaid `classDiagram` of the domain model (dates `dateTime`, no `due_date`, `emprestimos.manager_id`, `equipamento_imagens`). `dominio.png` and `er.png` rendered with mermaid-cli (using the installed Brave as the browser) and inserted in sections 4 and 5.
- Section 5.9: table `equipamento_imagens`; `er.md` has it too.
- Section 7 split in 6 parts: date model, overlap rule, roles and Gates, business rules in models, Web decisions (from [[040 - Web pages for every role]]), API and organization.
- Section 10: result of the last run (392 tests, 1629 assertions, all passing); 39 test files.
- Section 11: concrete contribution of João and Yuri with issue and PR numbers (from `gh` and `git log`), Manuel's PR numbers, and the link to the tools used (RNF05).

## Changed
- Section 3.2: every RF is `implementado`, with the real Web route, API route and model method (the Web is complete, [[040 - Web pages for every role]]). RF06 now exists (`HistoricoController`).
- Section 3.4: RNF03 and RNF05 `implementado`; RNF12 describes what the Web does (no audit); the old RNF15 is now RNF14 ("RNF15 na Entrega 1"); out-of-scope paragraph (not claimed as confirmed by the teacher).
- Section 8.5: 69 tests in `tests/Feature/Web` (it said 46).

## Decisions
- The "Rascunho (Manuel)" note in section 8 is kept: the Web section is Manuel's to confirm.
- RNF05 counts: 62 issues, 66 pull requests (65 merged, 1 open), boards "PhotoLend" (59 items) and "MainKan" (62 items).

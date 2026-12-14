---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-14
branch: docs/59-report-api-decisions
tags: [changelog, docs, report]
---

# 043 - Report API decisions

Back to [[TODO]] · Previous: [[042 - Defense end to end resources]]

## Summary
Section 9 of the report ("Decisões") now lists every main API decision, grouped by topic, instead of five short points.

## Changed
- `docs/report/report.md`, section 9: groups Arquitetura, Autenticação, Autorização, Operações que existem, Integridade dos dados, Respostas, Segurança, and Documentação e testes.
- Two points come from the Web pages ([[040 - Web pages for every role]]): the equipment photos are not exposed by the API, and deleting equipment through the API also deletes its photo files (model `deleted` event; the rows go by cascade).

## Decisions
- The full list lives in section 9 only. Section 7 keeps its short API points and its pointer to section 9 ([[039 - Report API sync]]).
- The Autorização group describes the Gates (`gerir`, `administrar`, `aceder-reserva`) and `can:` routes from [[041 - Authorization with Gates]], not the old role middleware.
- No code or `docs/api.md` change.

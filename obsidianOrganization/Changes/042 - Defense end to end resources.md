---
commit: (not committed yet)
author: João Bento
date: 2026-12-14
branch: docs/55-defense-e2e
tags: [changelog, docs]
---

# 042 - Defense end to end resources

Back to [[TODO]] · Previous: [[041 - Authorization with Gates]]

## Summary
The assignment asks each student to be responsible for the complete implementation of at least one resource, from the database to the Web interface and the API, with CRUD. The group split the work by layer, so each member now also owns one resource end to end for the individual defense (issue #55). Documentation only; no application code changed.

## Added
- `docs/defesa-joao.md`: defense notes for João (database and business rules) with the resource **Manutenção** end to end.
- `docs/defesa-yuri.md`: defense notes for Yuri (API) with the resource **Categoria** end to end, plus the Reservas API flow (create, approve, pickup, return).
- Each file has the file map per layer, a CRUD table (Web route, API method and URL, rule), a timed demo with curl commands, a "where is everything" table, likely questions and what to say.

## Changed
- `docs/defesa-manuel.md`: new section for **Equipamento** end to end (migrations, `Equipamento::isAvailable`, photos table and `ImagensEquipamento` service, Web, API); the demo starts with it; test counts updated (392 tests, 69 in `tests/Feature/Web`); removed the "personal file" line.
- `docs/report/report.md` (section 11): the TODO about one resource per student is replaced by a paragraph and a table (Aluno, Recurso ponta a ponta, Base de dados, Web, API).
- `obsidianOrganization/TODO.md`: the two defense items are ticked and the assignment-rule warning is marked as resolved.

## Decisions
| Student | Resource | Why |
|---|---|---|
| João Bento | Manutenção (`manutencoes`) | His business rules: maintenance blocks availability, cannot overlap an approved reservation, equipment state `manutencao`. |
| Manuel Santos | Equipamento (`equipamentos`, `equipamento_imagens`) | His catalogue, admin equipment pages and photos. |
| Yuri Moreira | Categoria (`categorias`) | His first API resource (changelogs 008 and 030); the smallest resource, so his demo adds the Reservas API flow. |

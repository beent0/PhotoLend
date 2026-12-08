---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/15-create-reservation
tags: [changelog, models, business-rules]
---

# 021 - Create reservation

Back to [[TODO]] · Previous: [[020 - Availability check]]

## Summary
`Reserva::book($user, $equipmentIds, $start, $end, $observations)` creates a pending reservation after checking RN03, the equipment list and availability (RN01, RN02). Web and API call it.

## Added
- `Reserva::book(...)`: static, throws `ValidationException` on a broken rule, otherwise creates the `pendente` reservation and attaches the equipment in a `DB::transaction`.
- `tests/Feature/CreateReservationTest.php` (7 tests).

## Changed
- Nothing existing.

## Decisions
- Guards in order: RN03 (error on `end_date`), no equipment, unknown ids, unavailable equipment (errors on `equipamentos`, the message names `brand model (serial_number)`).
- `end == start` is allowed (RN03 only forbids end before start).
- Dates are parsed with `Carbon::parse`, so strings and Carbon instances both work.
- Duplicate ids in the list are counted once.
- Guard clauses with Portuguese comments, as in projeto1; Web redirects back with the error, API answers 422.

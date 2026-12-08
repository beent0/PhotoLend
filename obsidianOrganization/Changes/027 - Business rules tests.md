---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/23-business-rules-tests
tags: [changelog, tests, business-rules]
---

# 027 - Business rules tests

Back to [[TODO]] · Previous: [[026 - Maintenance makes equipment unavailable]]

## Summary
One feature test per business rule RN01 to RN07, each a short story through the public model methods (`book`, `approve`, `pickUp`, `registerReturn`, `startMaintenance`). A reader can check each rule in one place.

## Added
- `tests/Feature/BusinessRulesTest.php` (7 tests: `test_rn01_...` to `test_rn07_...`).

## Changed
- Nothing existing. No app code changed.

## Decisions
- One story test per rule on top of the per-issue tests ([[020 - Availability check]] to [[026 - Maintenance makes equipment unavailable]]), so each RN is verifiable in one file.
- The RN03 CHECK constraint part (raw insert throws `QueryException`) only runs on MySQL; on other drivers only the model validation is tested.
- Time is frozen with `freezeSecond()` so period boundaries are stable.

---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-14
branch: fix/136-test-storage
tags: [changelog, tests, bug]
---

# 049 - Tests use a fake public disk

Back to [[TODO]] · Previous: [[048 - Landing page redesign]]

## Summary
Running `php artisan test` deleted the real photos in `storage/app/public/equipamentos/1` and `/2` (issue #136). Deleting an equipment deletes its photo folder (`Equipamento::booted`), and the tests that delete equipment (`AdminPagesTest`, `Api/EquipamentoTest`) ran on the real public disk. The test database starts its ids at 1, so it hit the same folders as the seeded equipment.

## Changed
- `tests/TestCase.php`: `setUp` calls `Storage::fake('public')`, so every test uses a fake public disk.
- `SeederTest` and `EquipamentoImagensTest`: their own `Storage::fake('public')` removed (now done once in `TestCase`). Their `Storage::disk('public')->assert...` checks still work on the fake disk.

## Decisions
- One fake in the base `TestCase` instead of one per test file: a new test that deletes equipment is safe without remembering to add it.

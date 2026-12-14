---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-14
branch: feat/132-seed-equipment-photos
tags: [changelog, seed, db]
---

# 047 - Seed equipment photos

Back to [[TODO]] · Previous: [[046 - Drop Annex A]]

## Summary
Every one of the 12 equipment from `EquipamentoSeeder` now has a cover photo, so `php artisan migrate:fresh --seed` always gives a catalogue with photos (issue #132). It uses the photo support that already exists (`equipamento_imagens`, the same folder as the admin form).

## Added
- `database/seeders/imagens/`: 12 JPEG photos (at most 1024 px, 1.1 MB in total), one per equipment.
- `database/seeders/imagens/CREDITOS.md`: author, license (CC BY or CC BY-SA) and source of each photo. These licenses require credit.
- `SeederTest::test_every_equipment_has_a_cover_photo`: every seeded equipment has a cover and its file exists.

## Changed
- `EquipamentoSeeder`: each catalogue entry has a 4th value, the photo file. The seeder copies it to `equipamentos/<equipment_id>/` on the `public` disk and creates the image row with `position` 0 (the cover).
- `SeederTest`: `Storage::fake('public')` in `setUp`, so the tests do not write real files.

## Decisions
- Photos from Wikimedia Commons and Flickr (found through Openverse), only free licenses.
- Six photos show the exact model (Canon EOS R6, Sony A7 IV, Nikon Z6 II, Sigma 35mm, Sony 85mm, Zoom H5). For the other six there was no free photo of the exact model, so a close model of the same type is used; `CREDITOS.md` says which.
- The photos live in the repository (not in `storage/`, which is not committed), so the seed works on any machine.

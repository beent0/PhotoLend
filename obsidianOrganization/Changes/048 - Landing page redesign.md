---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-14
branch: feat/134-landing-page
tags: [changelog, web]
---

# 048 - Landing page redesign

Back to [[TODO]] · Previous: [[047 - Seed equipment photos]]

## Summary
The home page (`/`, #26) was plain white and grey. It now has a dark top band with a photo from the catalogue behind the text, the catalogue by category with photos, and the steps of a reservation (issue #134). The logo is black across the whole site.

## Added
- `HomeController` (invokable): the photo for the top (an available equipment with a photo) and one row per category with its number of equipment and one example with a photo. Inactive equipment is left out, as in the catalogue for the utilizador.
- Tests in `UserPagesTest`: category counts leave out inactive equipment; the top photo is always an available equipment.

## Changed
- `routes/web.php`: `/` uses `HomeController` instead of `Route::view`.
- `welcome.blade.php`: new design. Colours of the equipment itself: black, white and one red accent (the REC dot of a camera). Headings in Archivo, text in Figtree like the rest of the site. Sections: top with photo, catalogue by category (each links to the catalogue filtered by that category), how a reservation goes, footer.
- Logo `text-gray-900` in `layouts/navigation.blade.php` and `layouts/guest.blade.php` (it was indigo), so it is the same on every page.
- `ExampleTest` uses `RefreshDatabase`: the home page now reads the database.

## Decisions
- Only Tailwind classes and `@foreach` over arrays, like the other views; no new CSS or JavaScript.
- Removed from the old page: the "Para quem é" section, the counters and the purple colour.
- Without photos in the database (seed without #132), the top band shows only the text and the category cards show a grey box.

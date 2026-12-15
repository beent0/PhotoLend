# Delivery 2 report

Delivery 2 report (due 11-12-2026), written in Portuguese. The built PDF is `PhotoLend_JB_MS_YM_Entrega2.pdf`.

## Files

- `report.md`: the report.
- `diagrams/er.md`, `diagrams/dominio.md`: Mermaid ER and domain model diagrams, from `database/migrations/`. The PNGs next to them (`er.png`, `dominio.png`) are the ones used in the report.
- `screenshots/`: the Web interface screenshots, embedded in section 8.6.
- `../api.md` (API documentation) is not part of the PDF; section 9 of the report points to it.

## Build the PDF

Option 1, Google Docs (as in Delivery 1): paste `report.md` into a Google Doc. Fix the headings and tables, insert the diagrams (`diagrams/*.png`) and screenshots as images, then File > Download > PDF.

Option 2, pandoc + a Chromium browser (no LaTeX needed). This is how `PhotoLend_JB_MS_YM_Entrega2.pdf` was built. `pdf.css` gives A4 pages with page numbers, sections that run on without forced page breaks, headings kept with the text after them, table rows that never split (short tables stay whole, long ones repeat their header), and the screenshots two per row:

```
cd docs/report
pandoc report.md -s --embed-resources --css pdf.css -M lang=pt-PT -M pagetitle="PhotoLend — Entrega 2" -o report.html
brave --headless --no-pdf-header-footer --print-to-pdf=PhotoLend_JB_MS_YM_Entrega2.pdf report.html
```

Any Chromium browser works (`chromium`, `google-chrome`). Delete `report.html` afterwards.

Mermaid does not render in pandoc, so the report uses the PNGs in `diagrams/`. After changing a `.md` diagram, render it again (mmdc writes `<name>-1.png` for Markdown input; rename it):

```
cd docs/report
npx -y @mermaid-js/mermaid-cli -s 3 -i diagrams/dominio.md -o diagrams/dominio.png
mv diagrams/dominio-1.png diagrams/dominio.png
```

Same for `er.md`. If mmdc cannot find a browser, give it one with `-p puppeteer.json` containing `{"executablePath": "/usr/bin/chromium", "args": ["--no-sandbox"]}`, or paste the code block into https://mermaid.live.

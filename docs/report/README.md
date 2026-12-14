# Delivery 2 report

Delivery 2 report (due 11-12-2026), written in Portuguese. The built PDF is `PhotoLend_JB_MS_YM_Entrega2.pdf`.

## Files

- `report.md`: the report.
- `diagrams/er.md`, `diagrams/dominio.md`: Mermaid ER and domain model diagrams, from `database/migrations/`. The PNGs next to them (`er.png`, `dominio.png`) are the ones used in the report.
- `screenshots/`: the Web interface screenshots, embedded in section 8.6.
- `../api.md`: API documentation. It is not copied into `report.md`: it is added at the end of the PDF as Annex A (see below), so there is only one copy to keep up to date.

## Build the PDF

Option 1, Google Docs (as in Delivery 1): paste `report.md` into a Google Doc, then paste `../api.md` under the "Anexo A" heading at the end. Fix the headings and tables, insert the diagrams (`diagrams/*.png`) and screenshots as images, then File > Download > PDF.

Option 2, pandoc + a Chromium browser (no LaTeX needed). This is how `PhotoLend_JB_MS_YM_Entrega2.pdf` was built. pandoc joins the files in this order, so `api.md` lands under "Anexo A"; `pdf.css` gives A4 pages, one numbered section per page, and readable tables:

```
cd docs/report
pandoc report.md ../api.md -s --embed-resources --css pdf.css -M lang=pt-PT -M pagetitle="PhotoLend — Entrega 2" -o report.html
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

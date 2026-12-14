# Delivery 2 report

Skeleton of the Delivery 2 PDF (due 11-12-2026), written in Portuguese.

## Files

- `report.md`: the report. Search for `TODO` to find what each member still has to write or confirm.
- `diagrams/er.md`, `diagrams/dominio.md`: Mermaid ER and domain model diagrams, from `database/migrations/`. The PNGs next to them (`er.png`, `dominio.png`) are the ones used in the report.
- `screenshots/`: put the Web interface screenshots here (the list is in section 8 of the report).
- `../api.md`: API documentation. It is not copied into `report.md`: it is added at the end of the PDF as Annex A (see below), so there is only one copy to keep up to date.

## Build the PDF

Option 1, Google Docs (as in Delivery 1): paste `report.md` into a Google Doc, then paste `../api.md` under the "Anexo A" heading at the end. Fix the headings and tables, insert the diagrams (`diagrams/*.png`) and screenshots as images, then File > Download > PDF.

Option 2, pandoc (joins the files in this order, so `api.md` lands under "Anexo A"):

```
cd docs/report
pandoc report.md ../api.md --toc -o report.pdf
```

Mermaid does not render in pandoc, so the report uses the PNGs in `diagrams/`. After changing a `.md` diagram, render it again (mmdc writes `<name>-1.png` for Markdown input; rename it):

```
cd docs/report
npx -y @mermaid-js/mermaid-cli -s 3 -i diagrams/dominio.md -o diagrams/dominio.png
mv diagrams/dominio-1.png diagrams/dominio.png
```

Same for `er.md`. If mmdc cannot find a browser, give it one with `-p puppeteer.json` containing `{"executablePath": "/usr/bin/chromium", "args": ["--no-sandbox"]}`, or paste the code block into https://mermaid.live.

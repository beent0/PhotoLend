# Delivery 2 report

Skeleton of the Delivery 2 PDF (due 11-12-2026), written in Portuguese.

## Files

- `report.md`: the report. Search for `TODO` to find what each member still has to write or confirm.
- `diagrams/er.md`: Mermaid ER diagram generated from `database/migrations/`.
- `screenshots/`: put the Web interface screenshots here (the list is in section 8 of the report).
- `../api.md`: API documentation. It is not copied into `report.md`: it is added at the end of the PDF as Annex A (see below), so there is only one copy to keep up to date.

## Build the PDF

Option 1, Google Docs (as in Delivery 1): paste `report.md` into a Google Doc, then paste `../api.md` under the "Anexo A" heading at the end. Fix the headings and tables, insert the ER diagram and screenshots as images, then File > Download > PDF.

Option 2, pandoc (joins the files in this order, so `api.md` lands under "Anexo A"):

```
cd docs/report
pandoc report.md ../api.md --toc -o report.pdf
```

Mermaid does not render in pandoc. Export the diagram to PNG first, for example by pasting the code block of `diagrams/er.md` into https://mermaid.live, or with `npx @mermaid-js/mermaid-cli -i diagrams/er.md -o diagrams/er.png`. Then add `![ER diagram](diagrams/er.png)` to section 5 of `report.md`.

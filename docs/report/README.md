# Delivery 2 report

Skeleton of the Delivery 2 PDF (due 11-12-2026), written in Portuguese.

## Files

- `report.md`: the report. Search for `TODO` to find what each member still has to write or confirm.
- `diagrams/er.md`: Mermaid ER diagram generated from `database/migrations/`.
- `screenshots/`: put the Web interface screenshots here (the list is in section 8 of the report).
- `../api.md`: API documentation, linked from section 9.

## Build the PDF

Option 1, Google Docs (as in Delivery 1): paste `report.md` into a Google Doc, fix the headings and tables, insert the ER diagram and screenshots as images, then File > Download > PDF.

Option 2, pandoc:

```
cd docs/report
pandoc report.md -o report.pdf
```

Mermaid does not render in pandoc. Export the diagram to PNG first, for example by pasting the code block of `diagrams/er.md` into https://mermaid.live, or with `npx @mermaid-js/mermaid-cli -i diagrams/er.md -o diagrams/er.png`. Then add `![ER diagram](diagrams/er.png)` to section 5 of `report.md`.

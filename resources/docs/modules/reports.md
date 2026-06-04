# Reports

**Routes:** `reports.index`, `reports.export` under `/reports`.
**Permission:** `view reports`.

A small operational reporting page. The current shape is intentionally minimal — summary metrics + a 30-day daily series + CSV export — and is meant to be extended per-project.

## Built-in series

- New users per day (last 30).
- Active users per day (based on login events).
- Media uploads per day.
- Activity log volume per day.

## Exports

`GET /reports/export/{type}` streams a CSV. The `{type}` is one of the series keys above.

## Adding a report

1. Add a private method on `ReportController` that returns a `Collection` of `['date' => ..., 'value' => ...]`.
2. Add it to the `summary()` and `series()` arrays in `index()`.
3. Add it to `pages/reports/index.tsx` as a card.
4. If you want CSV export, handle the new type in the `export()` method.

## Why so minimal?

Reports are the most product-specific module in the kit. Instead of pretending we know what you need, we ship the **scaffolding** (controller, page, CSV streaming, date range) and leave the actual report content to you.

Next: [System Health & Jobs](/docs/system-health).

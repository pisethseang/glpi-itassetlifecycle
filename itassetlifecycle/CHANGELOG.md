# Changelog

## 0.3.1 — Remove Operations Snapshot banner (2026-11-26)

- Removed the purple Operations Snapshot hero banner from Overview, including its duplicate coverage, data-gap badges and action buttons.
- The KPI cards now follow the scope indicator directly under the Portfolio at a glance heading.
- Kept warranty intelligence, lifecycle chart, inventory category breakdown, replacement queue, all other dashboard pages and GLPI permission checks.
- Removed unused banner styles and bumped stylesheet cache to v=031. No database changes.

## 0.3.0 — Operations dashboard redesign (2026-11-26)

- Added category breakdown, lifecycle donut, refined KPI and analytics panels, responsive design and redesigned replacement queue.

## 0.2.0 — Enhanced Overview KPI cards (2026-11-26)

- Rebuilt from the existing working GLPI 12 v0.1.0 plugin; unchanged five-section navigation and existing reports.
- KPI cards show scope-aware counts, one-decimal percentages, clear proportional bars and GLPI Tabler icons.
- Four cards: total assets, replacement candidates, expired warranties and warranties expiring in 90 days.
- Every card links to a filtered view; status explanations and accessible labels are included.
- Missing lifecycle date count remains visible as a compact link below the cards and in the existing lifecycle distribution chart.
- Improved responsive layout and reduced-motion support, with GLPI theme variables.
- No schema changes, custom tables, asset writes, third-party dependencies or new permissions.


## 0.1.0 — Initial UAT build (2026-11-26)

- Author: Piseth SEANG.
- GLPI 12 menu integration and native-style, responsive Overview.
- Four supported asset types: Computer, Monitor, Printer and NetworkEquipment.
- Read-only analysis of purchase dates, start-up dates, warranty and recorded values.
- Proposed configurable file-based target lifespans by GLPI itemtype.
- Asset Explorer, Warranty Intelligence, Replacement Planning, Reports, detail drill-downs.
- Filter controls, pagination, sortable asset table and CSV export.
- Profile, entity and per-record permission screening, with financial right check.
- No custom tables, ticket creation, GLPI asset edits or external integrations.

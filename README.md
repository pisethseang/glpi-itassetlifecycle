# IT Asset Lifecycle Dashboard for GLPI 12

**Version:** 0.3.1 (UAT candidate)  
**Author:** Piseth SEANG  
**License:** GPL-3.0-or-later  
**Plugin directory:** `itassetlifecycle`

## What it does

A read-only analysis dashboard for GLPI 12 inventory records, with native GLPI-style UI:

- **Overview:** streamlined, banner-free layout with upgraded GLPI-native KPI cards with scoped counts, proportions, progress indicators and drill-downs for all assets, replacement candidates, expired warranties and warranties expiring within 90 days. Missing lifecycle dates remain available through the data-quality link and lifecycle chart. The original charts, review queue and historical purchase-value panel are preserved.
- **Asset Explorer:** searchable, filterable, sortable asset table with GLPI record links and 25-row pagination.
- **Warranty:** expired, due within 90 days, active, missing or lifetime warranty register.
- **Replacement Planning:** assets older than the proposed target lifespan, with purchase values clearly identified as historical—not replacement quotations.
- **Reports:** asset type and lifecycle summaries with permission-filtered CSV export.
- **Asset investigation:** per-asset age, date basis, financial details (when authorized), state, warranty and suggested next action.

Supported GLPI item classes: `Computer`, `Monitor`, `Printer`, `NetworkEquipment`. Physical servers stored as `Computer` are included under the **Computers / servers** category, with the Computer age threshold in this release.

## Data sources

- `glpi_computers`, `glpi_monitors`, `glpi_printers`, `glpi_networkequipments`
- `glpi_infocoms` (`buy_date`, `use_date`, `warranty_date`, `warranty_duration`, `value`)
- `glpi_states`

No custom database tables, data edits, agents, credentials, tasks, or external services are required. Installing or uninstalling the plugin does not change your assets.

## Access control

1. User must be authenticated and able to view at least one supported GLPI asset type.
2. Queries are scoped to active GLPI entity IDs.
3. Each asset is additionally checked with `canViewItem()` **before** entering a summary, table or CSV export.
4. `Infocom::canViewItem()` and the `infocom` READ permission are required before showing purchase dates, warranty data or recorded purchase values.
5. The page exposes no write API or POST endpoint. CSV output escapes leading spreadsheet formula operators.

**Important:** Verify the plugin with a restricted GLPI profile in UAT. Actual permission and entity behavior depend on your GLPI configuration.

## Lifecycle rules

Thresholds are defined in `config/policy.php`:

| Itemtype | Target years |
| --- | ---: |
| Computer (including servers represented as Computer) | 5 |
| Monitor | 6 |
| Printer | 5 |
| NetworkEquipment | 7 |

- **Replacement review:** age is at or above the target.
- **Plan ahead:** age is within one year below the target.
- **Within target life:** age is younger than plan-ahead window.
- **Missing age data:** neither valid past `buy_date` nor `use_date` is available.

Age uses GLPI purchase date first, falling back to start-up date **with a visible basis label**. These are proposed operational policies, not GLPI defaults. You should review them before using for budget recommendations. The plugin does not automatically exclude retired states from replacement lists: technicians must check the displayed GLPI state and approve candidates manually.

Warranty is calculated independently from GLPI warranty start date and duration in calendar months. `-1` means lifetime; missing/zero duration is unknown. Expiry within 90 days is shown as a warning.

The summed **historical purchase value** is not a replacement budget. Currency symbols are intentionally omitted, because the stored GLPI values are not converted to a common currency and may be incomplete.

## Performance and limits

The analyzer scans the newest **1,200 candidate records per supported asset type** and screens each returned item for visibility. It displays a warning if any type exceeds the limit. Dashboard summaries, filtered views and CSV exports use the same authorized dataset within each request. For large deployments, use date/entity segmentation or develop a cache keyed by user/profile/entity permissions before raising the limit.

## Docker Desktop installation (UAT only)

**1. Inspect the containers:**

```bash
docker ps --format 'table {{.Names}}\t{{.Image}}\t{{.Status}}'
```

**2. Extract ZIP in your Mac Terminal** (from the folder containing the downloaded ZIP):

```bash
mkdir -p /tmp/ial-v031
unzip -oq itassetlifecycle_GLPI12_v0.3.1_PisethSEANG_NoBanner_UAT.zip -d /tmp/ial-v031
```

**3. Copy to the GLPI 12 container** (only if the plugin folder is not bind-mounted):

```bash
docker exec glpi mkdir -p /var/www/html/plugins/itassetlifecycle
docker cp /tmp/ial-v031/itassetlifecycle/. glpi:/var/www/html/plugins/itassetlifecycle/
docker restart glpi
```

If `/var/www/html/plugins` is bind-mounted, copy the `itassetlifecycle` folder into the **host-mounted** plugins directory instead, then restart GLPI. Don't overwrite other plugins.

**4. In GLPI**, open **Setup → Plugins**, install and enable **IT Asset Lifecycle Dashboard**. Open **Tools → IT Asset Lifecycle**. If the menu doesn't appear, sign out and in again to refresh GLPI's menu cache.

**5. Test** using a GLPI 12 administrator and a restricted technician profile. Check Overview, Asset Explorer, Warranty, Replacement Planning, Reports, drill-down links and CSV export. Where financial fields are empty, confirm financial information is populated and the profile has `infocom` READ permission.

## UAT acceptance checklist

- [ ] Plugin detected, installed and enabled on GLPI 12.0.x.
- [ ] Dashboard loads with 0 items and with real inventory.
- [ ] Filter by asset type/entity/status and keyword search.
- [ ] Asset table pagination and sort behavior.
- [ ] Warranty active/expired/soon/unknown/lifetime classifications.
- [ ] Replacement candidates and historical purchase values are accurate.
- [ ] Server records under Computer are not double-counted.
- [ ] GLPI asset drill-down links open valid assets.
- [ ] CSV only includes permitted rows, with no spreadsheet formulas executed.
- [ ] Unauthorized entity/asset and infocom details remain hidden.
- [ ] Light and dark GLPI themes and smaller-width layout.
- [ ] No asset records are changed during usage.

## Rollback / uninstall

In **Setup → Plugins**, disable then uninstall the plugin. Because v0.3.1 uses no custom database tables or hooks that modify GLPI data, uninstall has no asset data migration. Remove the folder `itassetlifecycle` if no longer needed. Keep your working plugins unchanged.

## Verification note

Pure-logic tests and PHP syntax checks are included; GLPI runtime behavior must be verified against your container. **Real GLPI 12 deployment and browser appearance are not verified** here; this ZIP is intentionally designated UAT.

## Upgrade to v0.3.1

Keep the plugin folder name `itassetlifecycle`. Before upgrading, back up the existing plugin directory (the plugin does not manage GLPI database tables). Extract this ZIP and replace the *contents* of `/var/www/html/plugins/itassetlifecycle` with the contents of the same directory in the ZIP. Restart the GLPI container or clear GLPI caches if needed. In **Setup → Plugins**, check that version **0.3.1** is shown; re-enable the plugin if GLPI requests it. Browser force-refresh may be needed to update CSS (the asset style URL is cache-busted at `v=031`).

No SQL updates, inventory inserts, `glpi_infocoms` modifications or new plugin tables are required. All current tab routes, menu entries, server-side permission checks, filters and CSV exports remain available.

### KPI semantics (only visible to authorized users)

KPI totals use the same permitted, filtered dataset as the Overview. Each percentage is calculated against the number of assets in the current filter. They represent the current scope, **not** historical trends. Warranty expiration and age-based replacement are separate classifications. Clicking a metric opens an asset or warranty page with the relevant filter selected. On an empty scope, values and percentages show zero.

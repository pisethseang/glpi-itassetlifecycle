<?php
include('../../../inc/includes.php');
PluginItassetlifecycleAnalyzer::requireAccess();
$h = [PluginItassetlifecycleAnalyzer::class, 'h'];
$scalar = static fn ($v, $fallback = '') => is_scalar($v) ? (string) $v : $fallback;
$view = PluginItassetlifecycleAnalyzer::requestView($scalar($_GET['view'] ?? 'overview'));
$type = PluginItassetlifecycleAnalyzer::filterType($scalar($_GET['type'] ?? 'all'));
$status = PluginItassetlifecycleAnalyzer::filterStatus($scalar($_GET['status'] ?? 'all'));
$warranty = PluginItassetlifecycleAnalyzer::filterWarranty($scalar($_GET['warranty'] ?? 'all'));
$sort = PluginItassetlifecycleAnalyzer::filterSort($scalar($_GET['sort'] ?? 'priority'));
$q = trim($scalar($_GET['q'] ?? ''));
$q = function_exists('mb_substr') ? mb_substr($q, 0, 100) : substr($q, 0, 100);
$dataset = PluginItassetlifecycleAnalyzer::load();
$allRows = $dataset['rows'];
$meta = $dataset['meta'];
$entityOptions = [];
foreach ($allRows as $r) { $entityOptions[$r['entity']] = $r['entity']; }
ksort($entityOptions, SORT_NUMERIC);
$requestedEntity = filter_var($scalar($_GET['entity'] ?? '-1'), FILTER_VALIDATE_INT);
$entity = ($requestedEntity !== false && isset($entityOptions[(int) $requestedEntity])) ? (int) $requestedEntity : -1;
$rows = PluginItassetlifecycleAnalyzer::filtered($allRows, $type, $entity, $status, $warranty, $q);
PluginItassetlifecycleAnalyzer::sortRows($rows, $sort);
$baseParams = [
    'type' => $type, 'entity' => $entity, 'status' => $status,
    'warranty' => $warranty, 'q' => $q, 'sort' => $sort,
];
$url = static function (string $page, array $extra = []) use ($baseParams): string {
    return PluginItassetlifecycleAnalyzer::url(array_merge($baseParams, ['view' => $page], $extra));
};
$totals = ['replace'=>0, 'monitor'=>0, 'healthy'=>0, 'missing'=>0];
$warranties = ['expired'=>0,'soon'=>0,'active'=>0,'unknown'=>0,'lifetime'=>0];
$typeCounts = [];
$replaceRows = [];
$recordedValue = 0.0;
$priced = 0;
$unpriced = 0;
foreach ($rows as $r) {
    $totals[$r['lifecycle']]++;
    $warranties[$r['warranty']]++;
    $typeCounts[$r['type']] = ($typeCounts[$r['type']] ?? 0) + 1;
    if ($r['lifecycle'] === 'replace') {
        $replaceRows[] = $r;
        if ($r['value'] !== null) {
            $recordedValue += $r['value'];
            $priced++;
        } else {
            $unpriced++;
        }
    }
}
$requestedPage = filter_var($scalar($_GET['page'] ?? '1'), FILTER_VALIDATE_INT);
$page = max(1, min(100000, (int) ($requestedPage ?: 1)));
$perPage = 25;
$pageCount = max(1, (int) ceil(count($rows) / $perPage));
$page = min($page, $view === 'planning' ? max(1, (int) ceil(count($replaceRows) / $perPage)) : $pageCount);
$displayRows = array_slice($rows, ($page - 1) * $perPage, $perPage);
$detailType = PluginItassetlifecycleAnalyzer::filterType($scalar($_GET['itemtype'] ?? ''));
$detailId = (int) $scalar($_GET['id'] ?? '0');
$detail = null;
if ($view === 'details' && $detailType !== 'all' && $detailId > 0) {
    foreach ($allRows as $r) {
        if ($r['type'] === $detailType && $r['id'] === $detailId) {
            $detail = $r;
            break;
        }
    }
}
if ($view === 'reports' && $scalar($_GET['format'] ?? '') === 'csv') {
    PluginItassetlifecycleAnalyzer::exportCsv($rows);
    exit;
}
$statuses = [
    'replace' => ['Replacement review', 'danger', 'ti-alert-triangle'],
    'monitor' => ['Plan ahead', 'warning', 'ti-clock-hour-4'],
    'healthy' => ['Within target life', 'success', 'ti-circle-check'],
    'missing' => ['Missing age data', 'muted', 'ti-help-circle'],
];
$warrantyLabels = [
    'expired' => ['Expired', 'danger'],
    'soon' => ['Expires in 90 days', 'warning'],
    'active' => ['Active', 'success'],
    'unknown' => ['Not recorded', 'muted'],
    'lifetime' => ['Lifetime', 'success'],
];
$ageText = static fn (array $r) => $r['age'] === null ? 'Unknown' : number_format($r['age'], 1) . ' years';
$typeText = static fn (string $type): string => PluginItassetlifecycleAnalyzer::TYPES[$type]['label'] ?? $type;

Html::header('IT Asset Lifecycle', $_SERVER['PHP_SELF'], 'tools', 'PluginItassetlifecycleDashboard', $view);
PluginItassetlifecycleAnalyzer::stylesheet();
?>
<main class="ial-shell ial-design-v3">
  <header class="ial-hero">
    <div class="ial-title">
      <span class="ial-eyebrow"><span class="ial-eyebrow-mark"><i class="ti ti-chart-dots-3" aria-hidden="true"></i></span> ASSET INTELLIGENCE <span class="ial-eyebrow-separator"></span> OPERATIONS CENTER</span>
      <h2>IT Asset Lifecycle <span class="ial-edition">Dashboard</span></h2>
      <p>One clear view of asset condition, coverage, and the work that needs your attention.</p>
    </div>
    <div class="ial-hero-actions">
      <span class="ial-readonly"><i class="ti ti-lock-check" aria-hidden="true"></i> Read-only analytics</span>
      <a class="btn btn-outline-primary btn-sm ial-export-btn" href="<?= $h($url('reports', ['format'=>'csv'])) ?>"><i class="ti ti-download me-1" aria-hidden="true"></i> Export report</a>
    </div>
  </header>
  <nav class="ial-tabs" aria-label="Lifecycle pages">
    <?php foreach (['overview'=>['Overview','ti-layout-dashboard'], 'assets'=>['Asset Explorer','ti-devices'], 'warranty'=>['Warranty','ti-shield-check'], 'planning'=>['Replacement Planning','ti-calendar-stats'], 'reports'=>['Reports','ti-file-analytics']] as $key => $tab): ?>
      <a class="ial-tab <?= $view === $key ? 'active' : '' ?>" href="<?= $h($url($key, ['page'=>1])) ?>" <?= $view === $key ? 'aria-current="page"' : '' ?>><i class="ti <?= $h($tab[1]) ?>"></i><?= $h($tab[0]) ?></a>
    <?php endforeach; ?>
  </nav>

  <form method="get" class="ial-filterbar" action="<?= $h(PluginItassetlifecycleAnalyzer::baseUrl()) ?>">
    <div class="ial-filter-heading"><div><i class="ti ti-adjustments-horizontal" aria-hidden="true"></i><strong>Refine dashboard</strong><span>Use filters to focus on a specific part of your estate</span></div><span class="ial-filter-label">APPLIES TO ALL SECTIONS</span></div>
    <input type="hidden" name="view" value="<?= $h($view === 'details' ? 'assets' : $view) ?>">
    <div class="ial-field"><label for="ial-type">Asset type</label><select class="form-select" id="ial-type" name="type"><option value="all">All asset types</option>
      <?php foreach (PluginItassetlifecycleAnalyzer::TYPES as $key => $def): ?><option value="<?= $h($key) ?>" <?= $key === $type ? 'selected' : '' ?>><?= $h($def['label']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="ial-field"><label for="ial-entity">Entity</label><select class="form-select" id="ial-entity" name="entity"><option value="-1">All permitted entities</option>
      <?php foreach ($entityOptions as $e): ?><option value="<?= (int) $e ?>" <?= $entity === (int) $e ? 'selected' : '' ?>>Entity #<?= (int) $e ?></option><?php endforeach; ?>
    </select></div>
    <div class="ial-field ial-field-wide"><label for="ial-search">Asset search</label><input class="form-control" id="ial-search" name="q" type="search" value="<?= $h($q) ?>" maxlength="100" placeholder="Name, serial or GLPI state"></div>
    <div class="ial-field"><label for="ial-status">Lifecycle status</label><select class="form-select" id="ial-status" name="status"><option value="all">All statuses</option>
      <?php foreach ($statuses as $key => $s): ?><option value="<?= $h($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= $h($s[0]) ?></option><?php endforeach; ?>
    </select></div>
    <div class="ial-filter-actions"><button type="submit" class="btn btn-primary"><i class="ti ti-filter me-1"></i> Apply</button><a class="btn btn-outline-secondary" href="<?= $h(PluginItassetlifecycleAnalyzer::url(['view' => $view === 'details' ? 'assets' : $view])) ?>">Reset</a></div>
  </form>

  <?php if (!empty($meta['capped'])): ?>
    <div class="ial-notice ial-notice-warning"><i class="ti ti-alert-triangle"></i> Analysis is limited to the newest <?= number_format(PluginItassetlifecycleAnalyzer::MAX_PER_TYPE) ?> candidates per type. Limited types: <?= $h(implode(', ', $meta['capped'])) ?>. Totals may be incomplete.</div>
  <?php endif; ?>
  <?php if (!$meta['infocom']): ?>
    <div class="ial-notice ial-notice-warning"><i class="ti ti-lock"></i> This GLPI profile does not have financial/administrative information read rights (infocom). Age, warranties and values are hidden; ask an administrator about access.</div>
  <?php endif; ?>
  <div class="ial-scope"><span><i class="ti ti-shield-check" aria-hidden="true"></i> <strong><?= number_format(count($rows)) ?></strong> authorized assets in view</span><span class="ial-scope-sep" aria-hidden="true"></span><span><?= (int) $meta['active_entities'] ?> active <?= (int) $meta['active_entities'] === 1 ? 'entity' : 'entities' ?></span><span class="ial-scope-sep" aria-hidden="true"></span><span>Age-based planning rules</span></div>

  <?php if ($view === 'overview'): ?>
    <?php
      $kpiScope = count($rows);
      $inWarranty = $warranties['active'] + $warranties['soon'] + $warranties['lifetime'];
      $inWarrantyPct = PluginItassetlifecycleAnalyzer::percent($inWarranty, $kpiScope);
      $lifecycleSlices = [
        PluginItassetlifecycleAnalyzer::percent($totals['replace'], $kpiScope),
        PluginItassetlifecycleAnalyzer::percent($totals['monitor'], $kpiScope),
        PluginItassetlifecycleAnalyzer::percent($totals['healthy'], $kpiScope),
      ];
      $slice1 = $lifecycleSlices[0];
      $slice2 = $slice1 + $lifecycleSlices[1];
      $slice3 = $slice2 + $lifecycleSlices[2];
      $kpiCards = [
        [
          'label'=>'Assets in scope','value'=>$kpiScope,'icon'=>'ti-devices','tone'=>'primary',
          'caption'=>'of visible inventory','action'=>'Open asset explorer','href'=>$url('assets'),
          'hint'=>'Current assets accessible to your GLPI profile after filters are applied.',
        ],
        [
          'label'=>'Replacement review','value'=>$totals['replace'],'icon'=>'ti-refresh-alert','tone'=>'danger',
          'caption'=>'of visible inventory','action'=>'Review candidates','href'=>$url('planning', ['status'=>'all']),
          'hint'=>'Candidates have met the proposed age threshold; replacement requires an independent decision.',
        ],
        [
          'label'=>'Expired warranty','value'=>$warranties['expired'],'icon'=>'ti-shield-x','tone'=>'warning',
          'caption'=>'of visible inventory','action'=>'Inspect expired assets','href'=>$url('warranty', ['status'=>'all','warranty'=>'expired']),
          'hint'=>'Warranty expired according to authorized GLPI financial data; not an automatic replacement recommendation.',
        ],
        [
          'label'=>'Expiring in 90 days','value'=>$warranties['soon'],'icon'=>'ti-calendar-time','tone'=>'indigo',
          'caption'=>'of visible inventory','action'=>'View upcoming expiries','href'=>$url('warranty', ['status'=>'all','warranty'=>'soon']),
          'hint'=>'Warranty end date lies between today and the next 90 days, inclusive.',
        ],
      ];
    ?>
    <div class="ial-section-heading ial-section-snapshot"><div><span class="ial-section-kicker">KEY METRICS</span><h3>Portfolio at a glance</h3><p>All figures recalculate from the selected filters and GLPI permissions.</p></div><span class="ial-today"><i class="ti ti-info-circle" aria-hidden="true"></i> Percentages are not historical trends</span></div>
    <section class="ial-kpis ial-kpis-v2" aria-label="Asset lifecycle key performance indicators">
      <?php foreach ($kpiCards as $card):
        $kpiPercent = PluginItassetlifecycleAnalyzer::percent($card['value'], $kpiScope);
        $kpiPercentText = number_format($kpiPercent, 1, '.', '');
      ?>
        <a class="ial-kpi ial-kpi-v2 ial-kpi-tone-<?= $h($card['tone']) ?>" href="<?= $h($card['href']) ?>"
           title="<?= $h($card['hint']) ?>"
           aria-label="<?= $h($card['label']) ?>: <?= number_format($card['value']) ?>, <?= $kpiPercentText ?> percent. <?= $h($card['action']) ?>">
          <span class="ial-kpi-v2-top"><span class="ial-kpi-v2-label"><?= $h($card['label']) ?></span><span class="ial-kpi-v2-icon" aria-hidden="true"><i class="ti <?= $h($card['icon']) ?>"></i></span></span>
          <span class="ial-kpi-v2-value"><?= number_format($card['value']) ?></span>
          <span class="ial-kpi-v2-meta"><span class="ial-kpi-v2-percent"><?= $kpiPercentText ?>%</span><span class="ial-kpi-v2-caption"><?= $h($card['caption']) ?></span></span>
          <span class="ial-kpi-v2-track" aria-hidden="true"><span class="ial-kpi-v2-fill" style="width: <?= $kpiPercentText ?>%"></span></span>
          <span class="ial-kpi-v2-action"><?= $h($card['action']) ?><i class="ti ti-arrow-up-right" aria-hidden="true"></i></span>
        </a>
      <?php endforeach; ?>
    </section>

    <div class="ial-analytics-grid">
      <section class="ial-panel ial-lifecycle-panel">
        <div class="ial-panel-head"><div><span class="ial-panel-eyebrow">ASSET AGE</span><h3>Lifecycle distribution</h3><p>Age compared with your proposed replacement targets</p></div><a class="ial-head-link" href="<?= $h($url('assets')) ?>">Explore <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></div>
        <div class="ial-donut-layout">
          <div class="ial-donut" role="img" aria-label="<?= $h('Lifecycle: '.number_format($totals['replace']).' replacement review, '.number_format($totals['monitor']).' plan ahead, '.number_format($totals['healthy']).' within target life, '.number_format($totals['missing']).' missing age data') ?>"
               style="background:conic-gradient(#e45d68 0% <?= $slice1 ?>%,#eeaa4d <?= $slice1 ?>% <?= $slice2 ?>%,#35ac91 <?= $slice2 ?>% <?= $slice3 ?>%,#a5adc0 <?= $slice3 ?>% 100%)">
            <div class="ial-donut-hole"><strong><?= number_format($kpiScope) ?></strong><span>total assets</span></div>
          </div>
          <div class="ial-donut-legend">
            <?php foreach (['replace','monitor','healthy','missing'] as $key): ?>
              <a class="ial-legend-row" href="<?= $h($url('assets',['status'=>$key])) ?>"><span class="ial-legend-name"><i class="ial-dot ial-dot-<?= $h($statuses[$key][1]) ?>"></i><?= $h($statuses[$key][0]) ?></span><span class="ial-legend-count"><?= number_format($totals[$key]) ?> <small><?= number_format(PluginItassetlifecycleAnalyzer::percent($totals[$key],$kpiScope),1) ?>%</small></span></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="ial-panel-footnote"><i class="ti ti-info-circle" aria-hidden="true"></i> Replacement review indicates an age threshold, not approval to purchase.</div>
      </section>
      <section class="ial-panel ial-coverage-panel">
        <div class="ial-panel-head"><div><span class="ial-panel-eyebrow">CONTRACT COVERAGE</span><h3>Warranty intelligence</h3><p>Calculated from authorized GLPI financial records</p></div><a class="ial-head-link" href="<?= $h($url('warranty',['status'=>'all'])) ?>">View all <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></div>
        <div class="ial-warranty-progress-caption"><span>Warranty coverage in force</span><strong><?= $meta['infocom'] ? number_format($inWarrantyPct,1).'%' : 'Unavailable' ?></strong></div>
        <div class="ial-warranty-meter" role="img" aria-label="<?= $h($meta['infocom'] ? 'Warranty in force for '.number_format($inWarranty).' of '.number_format($kpiScope).' assets' : 'Warranty financial information unavailable') ?>"><div style="width:<?= $meta['infocom'] ? $inWarrantyPct : 0 ?>%"></div></div>
        <div class="ial-warranty-cards">
          <?php foreach ([
            'expired'=>['Expired','ti-shield-x'],
            'soon'=>['Next 90 days','ti-calendar-time'],
            'active'=>['Active','ti-shield-check'],
            'unknown'=>['Not recorded','ti-help-circle']
          ] as $key=>$info): ?>
            <a href="<?= $h($url('warranty',['status'=>'all','warranty'=>$key])) ?>" class="ial-mini ial-mini-<?= $h($key) ?>"><span class="ial-mini-icon"><i class="ti <?= $h($info[1]) ?>" aria-hidden="true"></i></span><strong><?= number_format($warranties[$key]) ?></strong><span><?= $h($info[0]) ?></span></a>
          <?php endforeach; ?>
        </div>
        <div class="ial-panel-footnote"><i class="ti ti-info-circle" aria-hidden="true"></i> <?= $warranties['lifetime'] ? number_format($warranties['lifetime']).' lifetime coverage assets included in coverage in force. ' : '' ?>Expired coverage is not the same as replacement due.</div>
      </section>
    </div>

    <div class="ial-analytics-grid ial-analytics-grid-secondary">
      <section class="ial-panel ial-inventory-panel">
        <div class="ial-panel-head"><div><span class="ial-panel-eyebrow">ASSET MIX</span><h3>Inventory by category</h3><p>Distribution of the assets currently in scope</p></div><a class="ial-head-link" href="<?= $h($url('reports')) ?>">Reports <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></div>
        <div class="ial-type-stack" role="img" aria-label="<?= $h(implode(', ', array_map(static fn ($key, $def): string => $def['label'].': '.($typeCounts[$key] ?? 0), array_keys(PluginItassetlifecycleAnalyzer::TYPES), PluginItassetlifecycleAnalyzer::TYPES))) ?>">
          <?php foreach (PluginItassetlifecycleAnalyzer::TYPES as $key=>$def): ?><span class="ial-type-segment ial-type-segment-<?= $h(strtolower($key)) ?>" style="width:<?= PluginItassetlifecycleAnalyzer::percent($typeCounts[$key]??0,$kpiScope) ?>%"></span><?php endforeach; ?>
        </div>
        <div class="ial-category-grid">
          <?php foreach (PluginItassetlifecycleAnalyzer::TYPES as $key=>$def): $icon = ['Computer'=>'ti-device-desktop','Monitor'=>'ti-device-desktop-analytics','Printer'=>'ti-printer','NetworkEquipment'=>'ti-network'][$key]; ?>
            <a href="<?= $h($url('assets',['type'=>$key,'status'=>'all'])) ?>" class="ial-category-item"><span class="ial-category-icon ial-cat-<?= $h(strtolower($key)) ?>"><i class="ti <?= $h($icon) ?>" aria-hidden="true"></i></span><span class="ial-category-copy"><strong><?= $h($def['label']) ?></strong><small><?= number_format(PluginItassetlifecycleAnalyzer::percent($typeCounts[$key]??0,$kpiScope),1) ?>% of total</small></span><span class="ial-category-count"><?= number_format($typeCounts[$key]??0) ?></span></a>
          <?php endforeach; ?>
        </div>
      </section>
      <section class="ial-panel ial-queue-panel">
        <div class="ial-panel-head"><div><span class="ial-panel-eyebrow">NEXT ACTION</span><h3>Replacement review queue</h3><p>Sample from candidates in the selected view</p></div><a class="ial-head-link" href="<?= $h($url('planning',['status'=>'all'])) ?>">View plan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a></div>
        <?php if (!$replaceRows): ?><div class="ial-empty"><i class="ti ti-circle-check" aria-hidden="true"></i> No replacement candidates in the current filter.</div><?php endif; ?>
        <?php foreach (array_slice($replaceRows,0,4) as $r): ?>
          <a class="ial-queue-item" href="<?= $h($url('details',['itemtype'=>$r['type'],'id'=>$r['id']])) ?>"><span class="ial-queue-icon"><i class="ti ti-device-desktop" aria-hidden="true"></i></span><span class="ial-queue-copy"><strong><?= $h($r['name']) ?></strong><small><?= $h($typeText($r['type'])) ?> · <?= $h($ageText($r)) ?> · target <?= (int)$r['target'] ?>y</small></span><span class="ial-queue-open" aria-label="Inspect asset"><i class="ti ti-arrow-up-right" aria-hidden="true"></i></span></a>
        <?php endforeach; ?>
        <a class="ial-queue-more" href="<?= $h($url('planning',['status'=>'all'])) ?>">See all <?= number_format(count($replaceRows)) ?> candidates <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
      </section>
    </div>

    <section class="ial-investment-strip">
      <span class="ial-investment-icon"><i class="ti ti-wallet" aria-hidden="true"></i></span><div class="ial-investment-copy"><span>HISTORICAL PURCHASE VALUE · REPLACEMENT CANDIDATES</span><strong><?= PluginItassetlifecycleAnalyzer::money($recordedValue) ?></strong><small><?= number_format($priced) ?> of <?= number_format(count($replaceRows)) ?> candidates have a recorded purchase value; <?= number_format($unpriced) ?> unpriced. Not a replacement budget or quote.</small></div>
      <a href="<?= $h($url('planning',['status'=>'all'])) ?>">Open replacement plan <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
    </section>
  <?php elseif ($view === 'assets'): ?>
    <div class="ial-section-heading"><div><h3>Asset lifecycle explorer</h3><p>Review current asset age, planning priority and warranty evidence</p></div><span class="ial-count"><?= count($rows) ?> assets</span></div>
    <div class="ial-panel"><div class="ial-table-toolbar"><span>Showing <?= count($displayRows) ?> of <?= count($rows) ?> assets</span><form method="get" action="<?= $h(PluginItassetlifecycleAnalyzer::baseUrl()) ?>"><input type="hidden" name="view" value="assets"><?php foreach ($baseParams as $k=>$v): if ($k==='sort') continue; ?><input type="hidden" name="<?= $h($k) ?>" value="<?= $h($v) ?>"><?php endforeach; ?><label for="ial-sort" class="visually-hidden">Sort assets</label><select class="form-select form-select-sm" name="sort" id="ial-sort" onchange="this.form.submit()"><option value="priority" <?= $sort==='priority'?'selected':'' ?>>Highest priority</option><option value="age" <?= $sort==='age'?'selected':'' ?>>Oldest first</option><option value="name" <?= $sort==='name'?'selected':'' ?>>Name A-Z</option><option value="warranty" <?= $sort==='warranty'?'selected':'' ?>>Warranty expiry</option></select><noscript><button class="btn btn-sm btn-primary">Sort</button></noscript></form></div>
    <div class="ial-table-scroll"><table class="table table-vcenter ial-table"><thead><tr><th>Asset / Serial</th><th>Type</th><th>GLPI State</th><th>Age</th><th>Warranty</th><th>Planning status</th><th class="ial-col-actions">Action</th></tr></thead><tbody>
      <?php foreach ($displayRows as $r): ?><tr><td><strong><?= $h($r['name']) ?></strong><small><?= $h($r['serial'] ?: 'No serial') ?> · ID <?= (int) $r['id'] ?></small></td><td><?= $h($typeText($r['type'])) ?></td><td><?= $h($r['state']) ?></td><td><strong><?= $h($ageText($r)) ?></strong><small><?= $h($r['age_basis']) ?> basis</small></td><td><span class="ial-pill ial-<?= $h($warrantyLabels[$r['warranty']][1]) ?>"><?= $h($warrantyLabels[$r['warranty']][0]) ?></span></td><td><span class="ial-pill ial-<?= $h($statuses[$r['lifecycle']][1]) ?>"><?= $h($statuses[$r['lifecycle']][0]) ?></span></td><td><a class="btn btn-outline-primary btn-sm" href="<?= $h($url('details', ['itemtype'=>$r['type'],'id'=>$r['id']])) ?>">Inspect</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php if (!$rows): ?><div class="ial-empty"><i class="ti ti-database-off"></i> No assets match the selected filters.</div><?php endif; ?>
    <?php if ($pageCount>1): ?><nav class="ial-pagination" aria-label="Pages"><span>Page <?= $page ?> / <?= $pageCount ?></span><div><a class="btn btn-outline-secondary btn-sm <?= $page===1?'disabled':'' ?>" href="<?= $h($url('assets', ['page'=>max(1,$page-1)])) ?>">Previous</a><a class="btn btn-outline-secondary btn-sm <?= $page===$pageCount?'disabled':'' ?>" href="<?= $h($url('assets', ['page'=>min($pageCount,$page+1)])) ?>">Next</a></div></nav><?php endif; ?></div>
  <?php elseif ($view === 'warranty'): ?>
    <div class="ial-section-heading"><div><h3>Warranty intelligence</h3><p>Expiry and missing warranty information by asset</p></div><span class="ial-count">Next <?= PluginItassetlifecycleAnalyzer::WARRANTY_SOON_DAYS ?> days</span></div>
    <section class="ial-kpis ial-three-kpis">
      <?php foreach (['expired'=>'Expired warranty', 'soon'=>'Expiring within 90 days', 'unknown'=>'No warranty record'] as $key=>$title): ?><a class="ial-kpi" href="<?= $h($url('warranty', ['warranty'=>$key,'status'=>'all'])) ?>"><span class="ial-kpi-top"><?= $h($title) ?><i class="ti ti-shield"></i></span><strong><?= number_format($warranties[$key]) ?></strong><span class="ial-kpi-foot">Filter by status <i class="ti ti-arrow-up-right"></i></span></a><?php endforeach; ?>
    </section>
    <section class="ial-panel"><div class="ial-table-toolbar"><strong>Warranty register</strong><form method="get" action="<?= $h(PluginItassetlifecycleAnalyzer::baseUrl()) ?>"><input type="hidden" name="view" value="warranty"><?php foreach ($baseParams as $k=>$v): if ($k==='warranty') continue; ?><input type="hidden" name="<?= $h($k) ?>" value="<?= $h($v) ?>"><?php endforeach; ?><label class="visually-hidden" for="ial-warranty-filter">Warranty status</label><select class="form-select form-select-sm" name="warranty" id="ial-warranty-filter" onchange="this.form.submit()"><option value="all">All warranties</option><?php foreach ($warrantyLabels as $key=>$info): ?><option value="<?= $h($key) ?>" <?= $warranty===$key?'selected':'' ?>><?= $h($info[0]) ?></option><?php endforeach; ?></select><noscript><button class="btn btn-primary btn-sm">Filter</button></noscript></form></div>
      <div class="ial-table-scroll"><table class="table ial-table table-vcenter"><thead><tr><th>Asset</th><th>Type</th><th>Warranty end</th><th>Coverage</th><th>Lifecycle</th><th>Action</th></tr></thead><tbody>
      <?php foreach ($displayRows as $r): ?><tr><td><strong><?= $h($r['name']) ?></strong><small>Entity #<?= (int) $r['entity'] ?></small></td><td><?= $h($typeText($r['type'])) ?></td><td><?= $h($r['warranty_end'] ?? 'Not recorded') ?></td><td><span class="ial-pill ial-<?= $h($warrantyLabels[$r['warranty']][1]) ?>"><?= $h($warrantyLabels[$r['warranty']][0]) ?></span></td><td><?= $h($statuses[$r['lifecycle']][0]) ?></td><td><a class="btn btn-outline-primary btn-sm" href="<?= $h($url('details', ['itemtype'=>$r['type'],'id'=>$r['id']])) ?>">Inspect</a></td></tr><?php endforeach; ?></tbody></table></div>
      <?php if (!$rows): ?><div class="ial-empty">No warranty records match these filters.</div><?php endif; ?>
      <?php if ($pageCount>1): ?><nav class="ial-pagination"><span>Page <?= $page ?> / <?= $pageCount ?></span><div><a class="btn btn-outline-secondary btn-sm <?= $page===1?'disabled':'' ?>" href="<?= $h($url('warranty', ['page'=>max(1,$page-1)])) ?>">Previous</a><a class="btn btn-outline-secondary btn-sm <?= $page===$pageCount?'disabled':'' ?>" href="<?= $h($url('warranty', ['page'=>min($pageCount,$page+1)])) ?>">Next</a></div></nav><?php endif; ?>
    </section>
    <div class="ial-help ial-bottom-note">Warranty dates are calculated from the GLPI warranty start date and duration in months. Lifetime warranty markers remain separate from missing data.</div>
  <?php elseif ($view === 'planning'): ?>
    <div class="ial-section-heading"><div><h3>Replacement planning</h3><p>Review equipment past its proposed target life</p></div><a class="btn btn-outline-primary btn-sm" href="<?= $h($url('reports', ['format'=>'csv','status'=>'replace'])) ?>"><i class="ti ti-download me-1"></i> Export candidates</a></div>
    <div class="ial-layout-two"><section class="ial-panel ial-plan-total"><span>Replacement candidates</span><strong><?= number_format(count($replaceRows)) ?></strong><p>Age-based candidates, not automatic purchasing decisions</p></section><section class="ial-panel ial-plan-total"><span>Recorded historical purchase value</span><strong><?= PluginItassetlifecycleAnalyzer::money($recordedValue) ?></strong><p>Value provided for <?= $priced ?> of <?= count($replaceRows) ?> candidates; <?= $unpriced ?> missing values</p></section></div>
    <section class="ial-panel"><div class="ial-panel-head"><div><h3>Candidate register</h3><p>Sorted by lifecycle priority and age</p></div></div><div class="ial-table-scroll"><table class="table ial-table table-vcenter"><thead><tr><th>Asset</th><th>Age / Target</th><th>Warranty</th><th>GLPI state</th><th>Recorded value</th><th>Action</th></tr></thead><tbody>
    <?php foreach (array_slice($replaceRows, ($page-1)*$perPage, $perPage) as $r): ?><tr><td><strong><?= $h($r['name']) ?></strong><small><?= $h($typeText($r['type'])) ?> · Entity #<?= (int) $r['entity'] ?></small></td><td><?= $h($ageText($r)) ?><small>Target <?= (int) $r['target'] ?> years</small></td><td><span class="ial-pill ial-<?= $h($warrantyLabels[$r['warranty']][1]) ?>"><?= $h($warrantyLabels[$r['warranty']][0]) ?></span></td><td><?= $h($r['state']) ?></td><td><?= PluginItassetlifecycleAnalyzer::money($r['value']) ?></td><td><a class="btn btn-outline-primary btn-sm" href="<?= $h($url('details', ['itemtype'=>$r['type'],'id'=>$r['id']])) ?>">Inspect</a></td></tr><?php endforeach; ?></tbody></table></div>
    <?php if (!$replaceRows): ?><div class="ial-empty">No replacement candidates in this scope. Use Reset to clear any status filter.</div><?php endif; ?>
    <?php $rp=max(1,(int)ceil(count($replaceRows)/$perPage)); if ($rp>1): ?><nav class="ial-pagination"><span>Page <?= $page ?> / <?= $rp ?></span><div><a class="btn btn-outline-secondary btn-sm <?= $page===1?'disabled':'' ?>" href="<?= $h($url('planning',['page'=>max(1,$page-1)])) ?>">Previous</a><a class="btn btn-outline-secondary btn-sm <?= $page>=$rp?'disabled':'' ?>" href="<?= $h($url('planning',['page'=>min($rp,$page+1)])) ?>">Next</a></div></nav><?php endif; ?>
    </section><div class="ial-help ial-bottom-note">This report is a planning shortlist. It does not create budgets, purchase orders, approvals, or changes to GLPI asset states. Cost totals use GLPI recorded values and may be incomplete.</div>
  <?php elseif ($view === 'reports'): ?>
    <div class="ial-section-heading"><div><h3>Asset lifecycle reports</h3><p>Summaries by type and permission-checked CSV exports</p></div><a class="btn btn-primary btn-sm" href="<?= $h($url('reports',['format'=>'csv'])) ?>"><i class="ti ti-download me-1"></i> Export filtered CSV</a></div>
    <div class="ial-layout-two"><section class="ial-panel"><div class="ial-panel-head"><div><h3>Assets by type</h3><p>Within current filters</p></div></div><table class="table ial-summary-table"><thead><tr><th>Asset type</th><th class="text-end">Count</th></tr></thead><tbody><?php foreach (PluginItassetlifecycleAnalyzer::TYPES as $key=>$def): ?><tr><td><?= $h($def['label']) ?></td><td class="text-end"><?= number_format($typeCounts[$key]??0) ?></td></tr><?php endforeach; ?></tbody></table></section><section class="ial-panel"><div class="ial-panel-head"><div><h3>Lifecycle status</h3><p>Priorities and data quality</p></div></div><table class="table ial-summary-table"><thead><tr><th>Status</th><th class="text-end">Assets</th></tr></thead><tbody><?php foreach ($statuses as $key=>$info): ?><tr><td><span class="ial-pill ial-<?= $h($info[1]) ?>"><?= $h($info[0]) ?></span></td><td class="text-end"><?= number_format($totals[$key]) ?></td></tr><?php endforeach; ?></tbody></table></section></div>
    <section class="ial-panel"><div class="ial-panel-head"><div><h3>Report definitions</h3><p>How to interpret the exported fields</p></div></div><div class="ial-info-grid"><div><strong>Asset age</strong><p>Purchase date is preferred; start-up date is a labeled fallback.</p></div><div><strong>Replacement candidates</strong><p>Age above the example threshold for the equipment type.</p></div><div><strong>Warranty</strong><p>GLPI start date plus warranty duration, not a replacement decision.</p></div><div><strong>Historical cost</strong><p>Existing purchase values only, not quotes or estimates.</p></div></div></section>
  <?php elseif ($view === 'details'): ?>
    <div class="ial-section-heading"><div><h3>Asset lifecycle investigation</h3><p>Review the evidence behind a lifecycle classification</p></div><a class="btn btn-outline-secondary btn-sm" href="<?= $h($url('assets',['page'=>1])) ?>"><i class="ti ti-arrow-left me-1"></i> Asset list</a></div>
    <?php if (!$detail): ?><section class="ial-panel ial-empty">This item is unavailable in your active permitted entity scope or outside the scan limit.</section><?php else: ?>
      <section class="ial-panel"><div class="ial-detail-head"><span class="ial-detail-icon"><i class="ti ti-device-desktop"></i></span><div><h3><?= $h($detail['name']) ?></h3><p><?= $h($typeText($detail['type'])) ?> · <?= $h($detail['serial'] ?: 'No serial') ?> · Entity #<?= (int) $detail['entity'] ?></p></div><a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener noreferrer" href="<?= $h(PluginItassetlifecycleAnalyzer::assetUrl($detail['type'], $detail['id'])) ?>">Open in GLPI <i class="ti ti-external-link ms-1"></i></a></div><div class="ial-info-grid">
      <?php foreach ([
        'Planning classification'=>$statuses[$detail['lifecycle']][0], 'Age'=>$ageText($detail), 'Age basis'=>$detail['age_basis'], 'Target lifespan'=>$detail['target'].' years', 'Purchase date'=>$detail['purchase_date']??'Not recorded', 'Age reference date'=>$detail['date']??'Not recorded', 'Warranty status'=>$warrantyLabels[$detail['warranty']][0], 'Warranty expiry'=>$detail['warranty_end']??'Not recorded', 'GLPI asset state'=>$detail['state'], 'Recorded purchase value'=>PluginItassetlifecycleAnalyzer::money($detail['value']),
      ] as $label=>$value): ?><div><span class="ial-detail-label"><?= $h($label) ?></span><strong><?= $h($value) ?></strong></div><?php endforeach; ?></div></section>
      <section class="ial-panel ial-advice"><h3><i class="ti ti-bulb"></i> Suggested review</h3><?php if ($detail['lifecycle']==='replace'): ?><p>The asset has passed its proposed age threshold. Verify its physical condition, role, GLPI state and current replacement price before approving any purchase.</p><?php elseif ($detail['lifecycle']==='monitor'): ?><p>Consider planning a replacement review during the next annual budgeting cycle. This is not an automatic approval.</p><?php elseif ($detail['lifecycle']==='missing'): ?><p>Review the asset's Financial and Administrative tab in GLPI. A purchase or start-up date is needed to calculate age.</p><?php else: ?><p>The asset is currently within its proposed target age. Continue routine checks and review warranty coverage separately.</p><?php endif; ?></section>
    <?php endif; ?>
  <?php endif; ?>
  <footer class="ial-footer"><span><i class="ti ti-lock-check"></i> GLPI permissions enforced · No inventory modifications</span><span>IT Asset Lifecycle v0.3.1 · Piseth SEANG</span></footer>
</main>
<?php Html::footer(); ?>

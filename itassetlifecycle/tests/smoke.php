<?php
// Local tests for pure lifecycle rules. Does not require a GLPI database.
define('GLPI_ROOT', '/tmp/mock-glpi');
require dirname(__DIR__) . '/inc/analyzer.class.php';
function eq($actual, $expected, $name) {
    if ($actual !== $expected) { fwrite(STDERR, "FAIL {$name}: " . var_export($actual, true) . " != " . var_export($expected, true) . "\n"); exit(1); }
    echo "PASS {$name}\n";
}
$today = new DateTimeImmutable('2026-11-26');
$policy = ['Computer'=>5, 'Monitor'=>6, 'Printer'=>5, 'NetworkEquipment'=>7];
$a = PluginItassetlifecycleAnalyzer::evaluate('Computer', ['buy_date'=>'2020-01-20', 'warranty_date'=>'2020-01-20','warranty_duration'=>36,'value'=>'899.95'], $today,$policy);
eq($a['lifecycle'],'replace','over-age computer');
eq($a['warranty'],'expired','warranty expired');
eq($a['value'],899.95,'purchase value');
$b = PluginItassetlifecycleAnalyzer::evaluate('Computer',['buy_date'=>'2022-05-01','warranty_date'=>'2026-11-01','warranty_duration'=>2],$today,$policy);
eq($b['lifecycle'],'monitor','within 1y of target');
eq($b['warranty'],'soon','warranty soon');
$c = PluginItassetlifecycleAnalyzer::evaluate('Monitor',['buy_date'=>null,'use_date'=>null,'warranty_duration'=>0],$today,$policy);
eq($c['lifecycle'],'missing','no age');
eq($c['warranty'],'unknown','no warranty');
$d = PluginItassetlifecycleAnalyzer::evaluate('Printer',['buy_date'=>'2025-01-01','warranty_duration'=>-1],$today,$policy);
eq($d['warranty'],'lifetime','lifetime warranty');
$e = PluginItassetlifecycleAnalyzer::evaluate('Printer',['use_date'=>'2022-01-01'], $today,$policy);
eq($e['age_basis'],'Start-up','fallback age basis');
eq($e['lifecycle'],'monitor','startup fallback');
$f = PluginItassetlifecycleAnalyzer::evaluate('Computer',['buy_date'=>'2035-01-01','use_date'=>'2022-01-01'], $today,$policy);
eq($f['age_basis'],'Start-up','ignore future purchase date');
$g=PluginItassetlifecycleAnalyzer::evaluate('Computer',['buy_date'=>'2021-11-26'],$today,$policy);
eq($g['lifecycle'],'replace','exact 5-year anniversary');
$h=PluginItassetlifecycleAnalyzer::evaluate('Computer',['buy_date'=>'2021-11-27'],$today,$policy);
eq($h['lifecycle'],'monitor','one day before 5-year anniversary');
$m=PluginItassetlifecycleAnalyzer::evaluate('Computer',['warranty_date'=>'2024-01-31','warranty_duration'=>1],$today,$policy);
eq($m['warranty_end'],'2024-02-29','calendar-month warranty clamped');
$filtered = PluginItassetlifecycleAnalyzer::filtered([
    ['type'=>'Computer','entity'=>0,'lifecycle'=>'replace','warranty'=>'expired','name'=>'PC-A','serial'=>'A','state'=>'In use'],
    ['type'=>'Monitor','entity'=>1,'lifecycle'=>'healthy','warranty'=>'active','name'=>'MON-1','serial'=>'B','state'=>'In use'],
], 'Computer', 0, 'replace', 'expired', 'pc');
eq(count($filtered),1,'combined filters');
eq(PluginItassetlifecycleAnalyzer::csvCell('=HYPERLINK("bad")'), "'=HYPERLINK(\"bad\")",'formula escaped');
eq(PluginItassetlifecycleAnalyzer::csvCell('  +1'), "'  +1",'whitespace formula escaped');
eq(PluginItassetlifecycleAnalyzer::filterType('NotAClass'),'all','type allowlist');
eq(PluginItassetlifecycleAnalyzer::percent(59,304),19.4,'replacement percentage');
eq(PluginItassetlifecycleAnalyzer::percent(182,304),59.9,'expired percentage');
eq(PluginItassetlifecycleAnalyzer::percent(13,304),4.3,'expiring-soon percentage');
eq(PluginItassetlifecycleAnalyzer::percent(0,0),0.0,'empty scope percentage');
eq(PluginItassetlifecycleAnalyzer::percent(12,10),100.0,'percentage clamping');
echo "All smoke tests passed.\n";

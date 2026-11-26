<?php
if (!defined('GLPI_ROOT')) {
    return;
}

/**
 * Read-only lifecycle calculations. The viewer's active entities AND each
 * asset's own canViewItem() decision are applied before analytics or exports.
 */
class PluginItassetlifecycleAnalyzer
{
    public const TYPES = [
        'Computer' => ['label' => 'Computers / servers', 'table' => 'glpi_computers', 'form' => 'computer.form.php'],
        'Monitor' => ['label' => 'Monitors', 'table' => 'glpi_monitors', 'form' => 'monitor.form.php'],
        'Printer' => ['label' => 'Printers', 'table' => 'glpi_printers', 'form' => 'printer.form.php'],
        'NetworkEquipment' => ['label' => 'Network equipment', 'table' => 'glpi_networkequipments', 'form' => 'networkequipment.form.php'],
    ];
    public const MAX_PER_TYPE = 1200;
    public const WARRANTY_SOON_DAYS = 90;
    public const PLAN_AHEAD_YEARS = 1;

    public static function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function baseUrl(): string
    {
        global $CFG_GLPI;
        return rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/') . '/plugins/itassetlifecycle/front/index.php';
    }

    public static function url(array $params = []): string
    {
        return self::baseUrl() . ($params ? '?' . http_build_query($params) : '');
    }

    public static function assetUrl(string $type, int $id): string
    {
        global $CFG_GLPI;
        if (!isset(self::TYPES[$type]) || $id < 1) {
            return '#';
        }
        return rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/') . '/front/'
            . self::TYPES[$type]['form'] . '?id=' . $id;
    }

    public static function stylesheet(): void
    {
        global $CFG_GLPI;
        $root = rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/');
        echo '<link rel="stylesheet" href="' . self::h($root . '/plugins/itassetlifecycle/css/lifecycle.css?v=031') . '">';
    }

    public static function requireAccess(): void
    {
        if (!Session::getLoginUserID() || !PluginItassetlifecycleDashboard::canAccess()) {
            throw new RuntimeException('You do not have permission to view these GLPI assets.');
        }
    }

    public static function policy(): array
    {
        return require dirname(__DIR__) . '/config/policy.php';
    }

    public static function requestView(string $v): string
    {
        return in_array($v, ['overview','assets','warranty','planning','reports','details'], true) ? $v : 'overview';
    }

    public static function filterType(string $type): string
    {
        return isset(self::TYPES[$type]) ? $type : 'all';
    }

    public static function filterStatus(string $status): string
    {
        return in_array($status, ['replace','monitor','healthy','missing'], true) ? $status : 'all';
    }

    public static function filterWarranty(string $warranty): string
    {
        return in_array($warranty, ['expired','soon','active','unknown','lifetime'], true) ? $warranty : 'all';
    }

    public static function filterSort(string $sort): string
    {
        return in_array($sort, ['priority','name','age','warranty'], true) ? $sort : 'priority';
    }

    /** Interpret a GLPI YYYY-MM-DD date, rejecting zero/future values. */
    public static function parsedDate($value): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($date !== false && $date->format('Y-m-d') === $value) ? $date : null;
    }

    /** Pure calculation; avoids conflating unknown and expired warranty. */
    public static function evaluate(string $type, array $info, ?DateTimeImmutable $now = null, ?array $policy = null): array
    {
        $now = ($now ?? new DateTimeImmutable('today'))->setTime(0, 0);
        $policy = $policy ?? self::policy();
        $target = (int) ($policy[$type] ?? 5);
        $buy = self::parsedDate($info['buy_date'] ?? null);
        $use = self::parsedDate($info['use_date'] ?? null);
        $basis = 'Unknown';
        $start = null;
        if ($buy !== null && $buy <= $now) {
            $start = $buy;
            $basis = 'Purchase';
        } elseif ($use !== null && $use <= $now) {
            $start = $use;
            $basis = 'Start-up';
        }
        $age = $start ? round($start->diff($now)->days / 365.2425, 2) : null;
        $status = 'missing';
        if ($start !== null) {
            // Use exact calendar anniversaries for status (not rounded decimal age).
            $replaceAnniversary = $start->modify('+' . $target . ' years');
            $planningAnniversary = $start->modify('+' . max(0, $target - self::PLAN_AHEAD_YEARS) . ' years');
            $status = $now >= $replaceAnniversary ? 'replace' : ($now >= $planningAnniversary ? 'monitor' : 'healthy');
        }

        $duration = isset($info['warranty_duration']) ? (int) $info['warranty_duration'] : 0;
        $wstart = self::parsedDate($info['warranty_date'] ?? null);
        $warranty = 'unknown';
        $end = null;
        $daysRemaining = null;
        if ($duration === -1) {
            $warranty = 'lifetime';
        } elseif ($duration > 0 && $duration <= 1200 && $wstart !== null) {
            // GLPI/MariaDB ADDDATE(INTERVAL MONTH) clamps end-of-month days.
            $firstTarget = $wstart->modify('first day of this month')->modify('+' . $duration . ' months');
            $endDay = min((int) $wstart->format('j'), (int) $firstTarget->format('t'));
            $end = $firstTarget->setDate((int) $firstTarget->format('Y'), (int) $firstTarget->format('m'), $endDay);
            $daysRemaining = (int) $now->diff($end)->format('%r%a');
            $warranty = $daysRemaining < 0 ? 'expired' : ($daysRemaining <= self::WARRANTY_SOON_DAYS ? 'soon' : 'active');
        }
        $value = isset($info['value']) && $info['value'] !== '' && is_numeric($info['value'])
            ? (float) $info['value'] : null;
        return [
            'age' => $age,
            'age_basis' => $basis,
            'lifecycle' => $status,
            'target' => $target,
            'date' => $start ? $start->format('Y-m-d') : null,
            'purchase_date' => $buy ? $buy->format('Y-m-d') : null,
            'warranty' => $warranty,
            'warranty_end' => $end ? $end->format('Y-m-d') : null,
            'days_remaining' => $daysRemaining,
            'value' => $value,
        ];
    }

    /** Returns only asset records independently authorized by the current user. */
    public static function load(): array
    {
        global $DB;
        self::requireAccess();
        $active = array_values(array_unique(array_filter(
            array_map('intval', (array) Session::getActiveEntities()),
            static fn (int $id): bool => $id >= 0
        )));
        $infoAccess = Session::haveRight('infocom', READ);
        $policy = self::policy();
        $now = new DateTimeImmutable('today');
        $rows = [];
        $capped = [];
        if (!$active) {
            return ['rows' => [], 'meta' => ['capped' => [], 'infocom' => $infoAccess, 'active_entities' => 0]];
        }
        foreach (self::TYPES as $class => $def) {
            if (!class_exists($class) || !$class::canView()) {
                continue;
            }
            $query = $DB->request([
                'FROM' => $def['table'],
                'WHERE' => ['is_deleted' => 0, 'entities_id' => $active],
                'ORDER' => ['id DESC'],
                'LIMIT' => self::MAX_PER_TYPE + 1,
            ]);
            $scanned = 0;
            foreach ($query as $record) {
                $scanned++;
                if ($scanned > self::MAX_PER_TYPE) {
                    $capped[] = $def['label'];
                    break;
                }
                if (!empty($record['is_template'])) {
                    continue;
                }
                $item = new $class();
                $item->getFromResultSet($record);
                if (!$item->canViewItem()) {
                    continue;
                }
                $id = (int) $record['id'];
                if ($id < 1) {
                    continue;
                }
                $rows[$class . ':' . $id] = [
                    'type' => $class,
                    'id' => $id,
                    'name' => trim((string) ($record['name'] ?? '')) ?: ($class . ' #' . $id),
                    'serial' => trim((string) ($record['serial'] ?? '')),
                    'entity' => (int) $record['entities_id'],
                    'state_id' => (int) ($record['states_id'] ?? 0),
                    'info' => [],
                ];
            }
        }

        // Read financial details only with the native GLPI infocom permission.
        // Filter a second time via Infocom::canViewItem() before using any fields.
        if ($infoAccess && $rows) {
            foreach (self::TYPES as $class => $_) {
                $ids = [];
                foreach ($rows as $row) {
                    if ($row['type'] === $class) {
                        $ids[] = $row['id'];
                    }
                }
                foreach (array_chunk($ids, 200) as $chunk) {
                    foreach ($DB->request([
                        'FROM' => 'glpi_infocoms',
                        'WHERE' => ['itemtype' => $class, 'items_id' => $chunk, 'entities_id' => $active],
                        'ORDER' => ['id DESC'],
                    ]) as $info) {
                        $key = $class . ':' . (int) $info['items_id'];
                        if (!isset($rows[$key]) || $rows[$key]['info'] !== []) {
                            continue;
                        }
                        $obj = new Infocom();
                        $obj->getFromResultSet($info);
                        if (!$obj->canViewItem()) {
                            continue;
                        }
                        $rows[$key]['info'] = $info;
                    }
                }
            }
        }
        $stateIds = array_values(array_unique(array_filter(array_column($rows, 'state_id'))));
        $stateNames = [];
        if ($stateIds) {
            foreach ($DB->request([
                'SELECT' => ['id', 'name'],
                'FROM' => 'glpi_states',
                'WHERE' => ['id' => $stateIds],
            ]) as $state) {
                $stateNames[(int) $state['id']] = (string) $state['name'];
            }
        }
        foreach ($rows as &$row) {
            $row += self::evaluate($row['type'], $row['info'], $now, $policy);
            $row['state'] = $stateNames[$row['state_id']] ?? 'Not set';
            unset($row['info']);
        }
        unset($row);
        return ['rows' => array_values($rows), 'meta' => [
            'capped' => $capped,
            'infocom' => $infoAccess,
            'active_entities' => count($active),
        ]];
    }

    public static function filtered(array $rows, string $type, int $entity, string $status, string $warranty, string $q): array
    {
        return array_values(array_filter($rows, static function (array $row) use ($type, $entity, $status, $warranty, $q): bool {
            return ($type === 'all' || $row['type'] === $type)
                && ($entity < 0 || $row['entity'] === $entity)
                && ($status === 'all' || $row['lifecycle'] === $status)
                && ($warranty === 'all' || $row['warranty'] === $warranty)
                && ($q === '' || stripos($row['name'] . ' ' . $row['serial'] . ' ' . $row['state'], $q) !== false);
        }));
    }

    public static function sortRows(array &$rows, string $sort): void
    {
        $rank = ['replace' => 0, 'monitor' => 1, 'missing' => 2, 'healthy' => 3];
        usort($rows, static function (array $a, array $b) use ($sort, $rank): int {
            if ($sort === 'name') {
                $cmp = strcasecmp($a['name'], $b['name']);
            } elseif ($sort === 'age') {
                $cmp = ($b['age'] ?? -1) <=> ($a['age'] ?? -1);
            } elseif ($sort === 'warranty') {
                $cmp = strcmp((string) ($a['warranty_end'] ?? '9999-12-31'), (string) ($b['warranty_end'] ?? '9999-12-31'));
            } else {
                $cmp = ($rank[$a['lifecycle']] ?? 9) <=> ($rank[$b['lifecycle']] ?? 9);
                if (!$cmp) {
                    $cmp = ($b['age'] ?? -1) <=> ($a['age'] ?? -1);
                }
            }
            return $cmp ?: strcasecmp($a['name'], $b['name']);
        });
    }

    /** Prevent spreadsheet formulas when opening CSV with Excel or similar. */
    public static function csvCell($v): string
    {
        $s = (string) ($v ?? '');
        return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $s) ? "'" . $s : $s;
    }

    public static function exportCsv(array $rows): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="glpi_asset_lifecycle_' . date('Ymd') . '.csv"');
        header('Cache-Control: private, no-store');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Type', 'GLPI ID', 'Name', 'Serial', 'Entity ID', 'GLPI state', 'Age (years)', 'Age basis', 'Lifecycle status', 'Target lifespan (years)', 'Purchase date', 'Warranty status', 'Warranty end', 'Recorded purchase value']);
        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'csvCell'], [
                $row['type'], $row['id'], $row['name'], $row['serial'], $row['entity'], $row['state'],
                $row['age'], $row['age_basis'], $row['lifecycle'], $row['target'],
                $row['purchase_date'], $row['warranty'], $row['warranty_end'], $row['value'],
            ]));
        }
        fclose($out);
    }

    /** Percentage of the current permission-checked filter, clamped for safe UI output. */
    public static function percent(int $count, int $total): float
    {
        return $total > 0 ? min(100.0, round(max(0, $count) * 100 / $total, 1)) : 0.0;
    }

    public static function money($n): string
    {
        return $n === null ? 'Not recorded' : number_format((float) $n, 2);
    }
}

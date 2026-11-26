<?php
if (!defined('GLPI_ROOT')) {
    return;
}

class PluginItassetlifecycleDashboard extends CommonGLPI
{
    public static string $rightname = '';// Permission enforced per asset type/record

    public static function getTypeName($nb = 0)
    {
        return 'IT Asset Lifecycle Dashboard';
    }

    public static function canAccess(): bool
    {
        foreach (array_keys(PluginItassetlifecycleAnalyzer::TYPES) as $class) {
            if (class_exists($class) && $class::canView()) {
                return true;
            }
        }
        return false;
    }

    public static function getMenuContent()
    {
        if (!self::canAccess()) {
            return false;
        }
        $base = '/plugins/itassetlifecycle/front/index.php';
        return [
            'title' => 'IT Asset Lifecycle',
            'page' => $base,
            'icon' => 'ti ti-device-desktop-analytics',
            'options' => [
                'overview' => ['title' => 'Overview', 'page' => $base . '?view=overview', 'icon' => 'ti ti-layout-dashboard'],
                'assets'   => ['title' => 'Asset Explorer', 'page' => $base . '?view=assets', 'icon' => 'ti ti-devices'],
                'warranty' => ['title' => 'Warranty', 'page' => $base . '?view=warranty', 'icon' => 'ti ti-shield-check'],
                'planning' => ['title' => 'Replacement Planning', 'page' => $base . '?view=planning', 'icon' => 'ti ti-calendar-stats'],
                'reports'  => ['title' => 'Reports', 'page' => $base . '?view=reports', 'icon' => 'ti ti-file-analytics'],
            ],
        ];
    }
}

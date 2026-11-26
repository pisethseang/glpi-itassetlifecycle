<?php
/** IT Asset Lifecycle Dashboard for GLPI 12 | Author: Piseth SEANG */

define('PLUGIN_ITASSETLIFECYCLE_VERSION', '0.3.1');
define('PLUGIN_ITASSETLIFECYCLE_MIN_GLPI', '12.0.0');
define('PLUGIN_ITASSETLIFECYCLE_MAX_GLPI', '12.0.99');

function plugin_version_itassetlifecycle(): array
{
    return [
        'name' => 'IT Asset Lifecycle Dashboard',
        'version' => PLUGIN_ITASSETLIFECYCLE_VERSION,
        'author' => 'Piseth SEANG',
        'license' => 'GPLv3+',
        'homepage' => '',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_ITASSETLIFECYCLE_MIN_GLPI,
                'max' => PLUGIN_ITASSETLIFECYCLE_MAX_GLPI,
            ],
        ],
    ];
}

function plugin_itassetlifecycle_check_prerequisites(): bool
{
    return defined('GLPI_VERSION')
        && version_compare(GLPI_VERSION, PLUGIN_ITASSETLIFECYCLE_MIN_GLPI, '>=')
        && version_compare(GLPI_VERSION, PLUGIN_ITASSETLIFECYCLE_MAX_GLPI, '<');
}

function plugin_itassetlifecycle_check_config($verbose = false): bool
{
    return true;
}

function plugin_init_itassetlifecycle(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['itassetlifecycle'] = true;
    Plugin::registerClass('PluginItassetlifecycleDashboard');

    if (class_exists('Session') && Session::getLoginUserID()
        && PluginItassetlifecycleDashboard::canAccess()) {
        $PLUGIN_HOOKS['menu_toadd']['itassetlifecycle'] = [
            'tools' => 'PluginItassetlifecycleDashboard',
        ];
    }
}

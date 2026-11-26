<?php
/** No custom tables or writes. Installation does not alter GLPI asset data. */
function plugin_itassetlifecycle_install(): bool
{
    return true;
}

function plugin_itassetlifecycle_uninstall(): bool
{
    return true;
}

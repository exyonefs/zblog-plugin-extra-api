<?php
#注册插件
RegisterPlugin("extra_api", "ActivePlugin_extra_api");

require_once __DIR__ . '/bootstrap.php';

function ActivePlugin_extra_api()
{
    extra_api_active_modules();
}

function InstallPlugin_extra_api()
{
    extra_api_install_modules();
}

function UninstallPlugin_extra_api()
{
    extra_api_uninstall_modules();
}

function UpdatePlugin_extra_api()
{
    extra_api_update_modules();
}

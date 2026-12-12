<?php
#注册插件
RegisterPlugin("exyone_extra_api", "ActivePlugin_exyone_extra_api");

require_once __DIR__ . '/bootstrap.php';

function ActivePlugin_exyone_extra_api()
{
    exyone_extra_api_active_modules();
}

function InstallPlugin_exyone_extra_api()
{
    exyone_extra_api_install_modules();
}

function UninstallPlugin_exyone_extra_api()
{
    exyone_extra_api_uninstall_modules();
}

function UpdatePlugin_exyone_extra_api()
{
    exyone_extra_api_update_modules();
}

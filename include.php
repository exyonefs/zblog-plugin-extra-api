<?php
#注册插件
RegisterPlugin("exyone_toolkit", "ActivePlugin_exyone_toolkit");

require_once __DIR__ . '/bootstrap.php';

function ActivePlugin_exyone_toolkit()
{
    exyone_toolkit_active_modules();
}

function InstallPlugin_exyone_toolkit()
{
    exyone_toolkit_install_modules();
}

function UninstallPlugin_exyone_toolkit()
{
    exyone_toolkit_uninstall_modules();
}

function UpdatePlugin_exyone_toolkit()
{
    exyone_toolkit_update_modules();
}

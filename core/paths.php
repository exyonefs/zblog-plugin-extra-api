<?php
/**
 * Exyone 工具箱 统一路径解析
 */

function exyone_toolkit_path_plugin_rel()
{
    return 'zb_users/plugin/exyone_toolkit/';
}

function exyone_toolkit_path($path = '')
{
    global $zbp;
    return rtrim($zbp->path, '/\\') . '/' . exyone_toolkit_path_plugin_rel() . ltrim(str_replace('\\', '/', $path), '/');
}

function exyone_toolkit_url($path = '')
{
    global $zbp;
    return rtrim($zbp->host, '/') . '/' . exyone_toolkit_path_plugin_rel() . ltrim(str_replace('\\', '/', $path), '/');
}

function exyone_toolkit_module_url($module, $file = '')
{
    return exyone_toolkit_url('modules/' . $module . '/' . ltrim($file, '/'));
}

function exyone_toolkit_vendor_url($vendor, $file = '')
{
    return exyone_toolkit_url('vendor/' . $vendor . '/' . ltrim($file, '/'));
}

function exyone_toolkit_tools_url($tool = '')
{
    $url = exyone_toolkit_url('tools.php');
    return $tool === '' ? $url : $url . '?tool=' . urlencode($tool);
}

function exyone_toolkit_settings_url($section = '')
{
    $url = exyone_toolkit_url('ui/settings.php');
    return $section === '' ? $url : $url . '?section=' . urlencode($section);
}

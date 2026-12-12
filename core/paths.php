<?php
/**
 * Extra API 统一路径解析
 */

function exyone_extra_api_path_plugin_rel()
{
    return 'zb_users/plugin/exyone_extra_api/';
}

function exyone_extra_api_path($path = '')
{
    global $zbp;
    return rtrim($zbp->path, '/\\') . '/' . exyone_extra_api_path_plugin_rel() . ltrim(str_replace('\\', '/', $path), '/');
}

function exyone_extra_api_url($path = '')
{
    global $zbp;
    return rtrim($zbp->host, '/') . '/' . exyone_extra_api_path_plugin_rel() . ltrim(str_replace('\\', '/', $path), '/');
}

function exyone_extra_api_module_url($module, $file = '')
{
    return exyone_extra_api_url('modules/' . $module . '/' . ltrim($file, '/'));
}

function exyone_extra_api_vendor_url($vendor, $file = '')
{
    return exyone_extra_api_url('vendor/' . $vendor . '/' . ltrim($file, '/'));
}

function exyone_extra_api_tools_url($tool = '')
{
    $url = exyone_extra_api_url('tools.php');
    return $tool === '' ? $url : $url . '?tool=' . urlencode($tool);
}

function exyone_extra_api_settings_url($section = '')
{
    $url = exyone_extra_api_url('ui/settings.php');
    return $section === '' ? $url : $url . '?section=' . urlencode($section);
}

<?php
/**
 * Extra API 统一路径解析
 */

function extra_api_path_plugin_rel()
{
    return 'zb_users/plugin/extra_api/';
}

function extra_api_path($path = '')
{
    global $zbp;
    return rtrim($zbp->path, '/\\') . '/' . extra_api_path_plugin_rel() . ltrim(str_replace('\\', '/', $path), '/');
}

function extra_api_url($path = '')
{
    global $zbp;
    return rtrim($zbp->host, '/') . '/' . extra_api_path_plugin_rel() . ltrim(str_replace('\\', '/', $path), '/');
}

function extra_api_module_url($module, $file = '')
{
    return extra_api_url('modules/' . $module . '/' . ltrim($file, '/'));
}

function extra_api_vendor_url($vendor, $file = '')
{
    return extra_api_url('vendor/' . $vendor . '/' . ltrim($file, '/'));
}

function extra_api_tools_url($tool = '')
{
    $url = extra_api_url('tools.php');
    return $tool === '' ? $url : $url . '?tool=' . urlencode($tool);
}

function extra_api_settings_url($section = '')
{
    $url = extra_api_url('ui/settings.php');
    return $section === '' ? $url : $url . '?section=' . urlencode($section);
}

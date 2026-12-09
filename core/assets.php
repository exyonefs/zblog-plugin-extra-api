<?php
/**
 * Extra API 统一资源注册
 * 按 handle 去重，避免多个模块重复注入 head/footer。
 */

if (!isset($GLOBALS['extra_api_assets'])) {
    $GLOBALS['extra_api_assets'] = array(
        'header' => array(),
        'footer' => array(),
        'admin_header' => array(),
        'admin_footer' => array(),
    );
}

function extra_api_assets_register($handle, $type, $src, $area = 'header', $deps = array())
{
    if (!isset($GLOBALS['extra_api_assets'][$area])) {
        return;
    }
    if (isset($GLOBALS['extra_api_assets'][$area][$handle])) {
        return;
    }
    $GLOBALS['extra_api_assets'][$area][$handle] = array(
        'type' => $type,
        'src' => $src,
        'deps' => (array)$deps,
    );
}

function extra_api_assets_print($area)
{
    if (empty($GLOBALS['extra_api_assets'][$area])) {
        return;
    }
    foreach ($GLOBALS['extra_api_assets'][$area] as $asset) {
        if (substr($asset['src'], 0, 1) === '<') {
            echo $asset['src'] . "\r\n";
            continue;
        }
        if ($asset['type'] === 'css') {
            echo '<link rel="stylesheet" href="' . $asset['src'] . '" type="text/css" />' . "\r\n";
        } elseif ($asset['type'] === 'js') {
            echo '<script type="text/javascript" src="' . $asset['src'] . '"></script>' . "\r\n";
        } elseif ($asset['type'] === 'inline') {
            echo '<script type="text/javascript">' . $asset['src'] . '</script>' . "\r\n";
        }
    }
}

function extra_api_assets_header()
{
    extra_api_assets_print('header');
}

function extra_api_assets_footer()
{
    extra_api_assets_print('footer');
}

function extra_api_assets_admin_header()
{
    extra_api_assets_print('admin_header');
}

function extra_api_assets_admin_footer()
{
    extra_api_assets_print('admin_footer');
}

function extra_api_assets_has($handle, $area = 'header')
{
    return isset($GLOBALS['extra_api_assets'][$area][$handle]);
}

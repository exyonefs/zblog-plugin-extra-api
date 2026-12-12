<?php
/**
 * Exyone 工具箱 统一资源注册
 * 按 handle 去重，避免多个模块重复注入 head/footer。
 */

if (!isset($GLOBALS['exyone_toolkit_assets'])) {
    $GLOBALS['exyone_toolkit_assets'] = array(
        'header' => array(),
        'footer' => array(),
        'admin_header' => array(),
        'admin_footer' => array(),
    );
}

function exyone_toolkit_assets_register($handle, $type, $src, $area = 'header', $deps = array())
{
    if (!isset($GLOBALS['exyone_toolkit_assets'][$area])) {
        return;
    }
    if (isset($GLOBALS['exyone_toolkit_assets'][$area][$handle])) {
        return;
    }
    $GLOBALS['exyone_toolkit_assets'][$area][$handle] = array(
        'type' => $type,
        'src' => $src,
        'deps' => (array)$deps,
    );
}

function exyone_toolkit_assets_print($area)
{
    if (empty($GLOBALS['exyone_toolkit_assets'][$area])) {
        return;
    }
    foreach ($GLOBALS['exyone_toolkit_assets'][$area] as $asset) {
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

function exyone_toolkit_assets_header()
{
    exyone_toolkit_assets_print('header');
}

function exyone_toolkit_assets_footer()
{
    exyone_toolkit_assets_print('footer');
}

function exyone_toolkit_assets_admin_header()
{
    exyone_toolkit_assets_print('admin_header');
}

function exyone_toolkit_assets_admin_footer()
{
    exyone_toolkit_assets_print('admin_footer');
}

function exyone_toolkit_assets_has($handle, $area = 'header')
{
    return isset($GLOBALS['exyone_toolkit_assets'][$area][$handle]);
}

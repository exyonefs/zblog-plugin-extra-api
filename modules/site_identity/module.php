<?php
/**
 * 站点身份模块：整合旧 erx_Favicon 的站点图标能力。
 * 不读取旧 Config，所有配置统一走 exyone_toolkit_cfg_get('site_identity.*')。
 * 兼容 PHP 5.6，函数前缀统一为 exyone_toolkit_site_identity_。
 */

function exyone_toolkit_site_identity_register_assets()
{
    global $zbp;

    if (!exyone_toolkit_cfg_module_enabled('site_identity') || !function_exists('exyone_toolkit_assets_register')) {
        return;
    }

    $host = (isset($zbp) && is_object($zbp) && isset($zbp->host)) ? rtrim($zbp->host, '/') . '/' : '';
    $items = array(
        array('exyone-toolkit-site-favicon', 'favicon_enabled', 'favicon_code'),
        array('exyone-toolkit-site-apple', 'apple_enabled', 'apple_code'),
    );

    foreach ($items as $item) {
        if (exyone_toolkit_cfg_get('site_identity.' . $item[1], 0) != 1) {
            continue;
        }
        $code = (string)exyone_toolkit_cfg_get('site_identity.' . $item[2], '');
        if ($code === '') {
            continue;
        }
        // assets_print 会以 '<' 开头的 src 原样输出，因此 CSS 类型也可用于 head 声明标签。
        $code = str_replace('{$host}', $host, $code);
        exyone_toolkit_assets_register($item[0], 'css', $code, 'header');
    }
}


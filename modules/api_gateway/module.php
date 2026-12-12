<?php
/**
 * API 网关模块：统一 HTTP API 入口与鉴权元信息。
 * 路由由根目录 api.php -> core/api.php 的 exyone_toolkit_api_dispatch() 分发。
 * 兼容 PHP 5.6，函数前缀统一为 exyone_toolkit_api_gateway_。
 */

function exyone_toolkit_api_gateway_register_assets()
{
    // API 网关不输出页面资源。
}

/**
 * 返回已启用的能力域模块列表。
 */
function exyone_toolkit_api_gateway_api_info()
{
    $enabled = array();
    foreach (exyone_toolkit_cfg_sections() as $section => $def) {
        if ($section === 'system') {
            continue;
        }
        if (exyone_toolkit_cfg_module_enabled($section)) {
            $enabled[] = $section;
        }
    }
    return array(
        'plugin'  => 'exyone_toolkit',
        'version' => '2.0.0',
        'modules' => $enabled,
        'count'   => count($enabled),
    );
}

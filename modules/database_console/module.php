<?php
/**
 * 数据库控制台模块：Adminer 运维入口。
 * 兼容 PHP 5.6，函数前缀统一为 exyone_extra_api_database_console_。
 */

function exyone_extra_api_database_console_register_assets()
{
    // 运维工具为独立页面，不向前台注入资源。
}

function exyone_extra_api_database_console_api_info()
{
    return array(
        'module'  => 'database_console',
        'label'   => '数据库控制台',
        'enabled' => exyone_extra_api_cfg_module_enabled('database_console') ? 1 : 0,
        'tool'    => 'database',
        'url'     => exyone_extra_api_tools_url('database'),
    );
}

<?php
/**
 * 文件管理器模块：Tiny File Manager 运维入口。
 * 兼容 PHP 5.6，函数前缀统一为 exyone_extra_api_file_explorer_。
 */

function exyone_extra_api_file_explorer_register_assets()
{
    // 运维工具为独立页面，不向前台注入资源。
}

function exyone_extra_api_file_explorer_api_info()
{
    return array(
        'module'  => 'file_explorer',
        'label'   => '文件管理器',
        'enabled' => exyone_extra_api_cfg_module_enabled('file_explorer') ? 1 : 0,
        'tool'    => 'files',
        'url'     => exyone_extra_api_tools_url('files'),
    );
}

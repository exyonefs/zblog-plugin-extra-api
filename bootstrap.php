<?php
/**
 * Exyone 工具箱 统一引导层
 * 加载内核、全部能力域模块，并提供安装/升级/激活入口。
 */

$exyone_toolkit_core_files = array(
    'config.php',
    'paths.php',
    'cache.php',
    'assets.php',
    'hooks.php',
    'admin.php',
    'about.php',
    'api.php',
);
foreach ($exyone_toolkit_core_files as $exyone_toolkit_core_file) {
    require_once __DIR__ . '/core/' . $exyone_toolkit_core_file;
}
unset($exyone_toolkit_core_files, $exyone_toolkit_core_file);

$exyone_toolkit_module_dirs = array(
    'content_insights',
    'text_formatter',
    'feed_center',
    'sitemap_generator',
    'image_thumbnails',
    'site_identity',
    'editor_assistant',
    'database_console',
    'file_explorer',
    'api_gateway',
);
foreach ($exyone_toolkit_module_dirs as $exyone_toolkit_module_dir) {
    $file = __DIR__ . '/modules/' . $exyone_toolkit_module_dir . '/module.php';
    if (is_readable($file)) {
        require_once $file;
    }
}
unset($exyone_toolkit_module_dirs, $exyone_toolkit_module_dir, $file);

function exyone_toolkit_active_modules()
{
    exyone_toolkit_hooks_register();
}

function exyone_toolkit_install_modules()
{
    global $zbp;
    $cfg = $zbp->Config('exyone_toolkit');
    foreach (exyone_toolkit_cfg_defaults() as $key => $value) {
        $storeKey = exyone_toolkit_cfg_storage_key($key);
        if (!isset($cfg->{$storeKey})) {
            $cfg->{$storeKey} = $value;
        }
    }
    $zbp->SaveConfig('exyone_toolkit');
    exyone_toolkit_cfg_migrate_legacy();
    if (function_exists('exyone_toolkit_feed_center_build_xsl')) {
        exyone_toolkit_feed_center_build_xsl();
    }
}

function exyone_toolkit_uninstall_modules()
{
}

function exyone_toolkit_update_modules()
{
    exyone_toolkit_cfg_migrate_legacy();
    if (function_exists('exyone_toolkit_feed_center_build_xsl')) {
        exyone_toolkit_feed_center_build_xsl();
    }
}

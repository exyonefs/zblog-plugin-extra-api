<?php
/**
 * Extra API 统一引导层
 * 加载内核、全部能力域模块，并提供安装/升级/激活入口。
 */

$exyone_extra_api_core_files = array(
    'config.php',
    'paths.php',
    'cache.php',
    'assets.php',
    'hooks.php',
    'admin.php',
    'about.php',
    'api.php',
);
foreach ($exyone_extra_api_core_files as $exyone_extra_api_core_file) {
    require_once __DIR__ . '/core/' . $exyone_extra_api_core_file;
}
unset($exyone_extra_api_core_files, $exyone_extra_api_core_file);

$exyone_extra_api_module_dirs = array(
    'content_insights',
    'text_formatter',
    'output_optimizer',
    'feed_center',
    'sitemap_generator',
    'image_thumbnails',
    'media_lightbox',
    'site_identity',
    'editor_assistant',
    'id_recycler',
    'database_console',
    'file_explorer',
    'api_gateway',
);
foreach ($exyone_extra_api_module_dirs as $exyone_extra_api_module_dir) {
    $file = __DIR__ . '/modules/' . $exyone_extra_api_module_dir . '/module.php';
    if (is_readable($file)) {
        require_once $file;
    }
}
unset($exyone_extra_api_module_dirs, $exyone_extra_api_module_dir, $file);

function exyone_extra_api_active_modules()
{
    exyone_extra_api_hooks_register();
}

function exyone_extra_api_install_modules()
{
    global $zbp;
    $cfg = $zbp->Config('exyone_extra_api');
    foreach (exyone_extra_api_cfg_defaults() as $key => $value) {
        $storeKey = exyone_extra_api_cfg_storage_key($key);
        if (!isset($cfg->{$storeKey})) {
            $cfg->{$storeKey} = $value;
        }
    }
    $zbp->SaveConfig('exyone_extra_api');
    exyone_extra_api_cfg_migrate_legacy();
    if (function_exists('exyone_extra_api_feed_center_build_xsl')) {
        exyone_extra_api_feed_center_build_xsl();
    }
}

function exyone_extra_api_uninstall_modules()
{
}

function exyone_extra_api_update_modules()
{
    exyone_extra_api_cfg_migrate_legacy();
    if (function_exists('exyone_extra_api_feed_center_build_xsl')) {
        exyone_extra_api_feed_center_build_xsl();
    }
}

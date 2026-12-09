<?php
/**
 * Extra API 统一引导层
 * 加载内核、全部能力域模块，并提供安装/升级/激活入口。
 */

$extra_api_core_files = array(
    'config.php',
    'paths.php',
    'cache.php',
    'assets.php',
    'hooks.php',
    'admin.php',
    'about.php',
    'api.php',
);
foreach ($extra_api_core_files as $extra_api_core_file) {
    require_once __DIR__ . '/core/' . $extra_api_core_file;
}
unset($extra_api_core_files, $extra_api_core_file);

$extra_api_module_dirs = array(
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
foreach ($extra_api_module_dirs as $extra_api_module_dir) {
    $file = __DIR__ . '/modules/' . $extra_api_module_dir . '/module.php';
    if (is_readable($file)) {
        require_once $file;
    }
}
unset($extra_api_module_dirs, $extra_api_module_dir, $file);

function extra_api_active_modules()
{
    extra_api_hooks_register();
}

function extra_api_install_modules()
{
    global $zbp;
    $cfg = $zbp->Config('extra_api');
    foreach (extra_api_cfg_defaults() as $key => $value) {
        $storeKey = extra_api_cfg_storage_key($key);
        if (!isset($cfg->{$storeKey})) {
            $cfg->{$storeKey} = $value;
        }
    }
    $zbp->SaveConfig('extra_api');
    extra_api_cfg_migrate_legacy();
    if (function_exists('extra_api_feed_center_build_xsl')) {
        extra_api_feed_center_build_xsl();
    }
}

function extra_api_uninstall_modules()
{
}

function extra_api_update_modules()
{
    extra_api_cfg_migrate_legacy();
    if (function_exists('extra_api_feed_center_build_xsl')) {
        extra_api_feed_center_build_xsl();
    }
}

<?php
/**
 * Exyone 工具箱 统一钩子调度
 * 所有 Filter_Plugin_* 只在内核注册一次，再按需分发到模块。
 */

function exyone_toolkit_hooks_register()
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    Add_Filter_Plugin('Filter_Plugin_Zbp_MakeTemplatetags', 'exyone_toolkit_hooks_make_tags');
    Add_Filter_Plugin('Filter_Plugin_Admin_Header', 'exyone_toolkit_hooks_admin_header');
    Add_Filter_Plugin('Filter_Plugin_Admin_Footer', 'exyone_toolkit_hooks_admin_footer');
    Add_Filter_Plugin('Filter_Plugin_Admin_TopMenu', 'exyone_toolkit_hooks_top_menu');
    Add_Filter_Plugin('Filter_Plugin_Admin_LeftMenu', 'exyone_toolkit_hooks_left_menu');

    if (exyone_toolkit_cfg_module_enabled('feed_center')) {
        Add_Filter_Plugin('Filter_Plugin_Feed_Begin', 'exyone_toolkit_hooks_feed_begin');
        Add_Filter_Plugin('Filter_Plugin_Feed_End', 'exyone_toolkit_hooks_feed_end');
        Add_Filter_Plugin('Filter_Plugin_Cmd_Ajax', 'exyone_toolkit_hooks_cmd_ajax');
    }

    $contentModules = array('text_formatter', 'image_thumbnails', 'content_insights');
    foreach ($contentModules as $module) {
        if (exyone_toolkit_cfg_module_enabled($module)) {
            Add_Filter_Plugin('Filter_Plugin_ViewPost_Template', 'exyone_toolkit_hooks_view_post');
            Add_Filter_Plugin('Filter_Plugin_ViewList_Template', 'exyone_toolkit_hooks_view_list');
            break;
        }
    }

}

function exyone_toolkit_hooks_register_module_assets()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    foreach (exyone_toolkit_cfg_sections() as $section => $def) {
        if ($section === 'system' || !exyone_toolkit_cfg_module_enabled($section)) {
            continue;
        }
        $fn = 'exyone_toolkit_' . $section . '_register_assets';
        if (function_exists($fn)) {
            call_user_func($fn);
        }
    }
}

function exyone_toolkit_hooks_make_tags()
{
    global $zbp;
    exyone_toolkit_hooks_register_module_assets();
    if (isset($zbp->header)) {
        $header = exyone_toolkit_assets_build('header');
        foreach ($header as $line) {
            if (strpos($zbp->header, $line) === false) {
                $zbp->header .= $line . "\r\n";
            }
        }
    }
    if (isset($zbp->footer)) {
        $footer = exyone_toolkit_assets_build('footer');
        foreach ($footer as $line) {
            if (strpos($zbp->footer, $line) === false) {
                $zbp->footer .= $line . "\r\n";
            }
        }
    }
    if (exyone_toolkit_cfg_module_enabled('content_insights') && function_exists('exyone_toolkit_content_insights_make_tags')) {
        exyone_toolkit_content_insights_make_tags();
    }
}

function exyone_toolkit_assets_build($area)
{
    if (empty($GLOBALS['exyone_toolkit_assets'][$area])) {
        return array();
    }
    $lines = array();
    foreach ($GLOBALS['exyone_toolkit_assets'][$area] as $asset) {
        if (substr($asset['src'], 0, 1) === '<') {
            $lines[] = $asset['src'];
        } elseif ($asset['type'] === 'css') {
            $lines[] = '<link rel="stylesheet" href="' . $asset['src'] . '" type="text/css" />';
        } elseif ($asset['type'] === 'js') {
            $lines[] = '<script type="text/javascript" src="' . $asset['src'] . '"></script>';
        } elseif ($asset['type'] === 'inline') {
            $lines[] = '<script type="text/javascript">' . $asset['src'] . '</script>';
        }
    }
    return $lines;
}

function exyone_toolkit_hooks_admin_header()
{
    exyone_toolkit_hooks_register_module_assets();
    exyone_toolkit_assets_print('admin_header');
}

function exyone_toolkit_hooks_admin_footer()
{
    exyone_toolkit_assets_print('admin_footer');
}

function exyone_toolkit_hooks_top_menu(&$m)
{
    $logo = exyone_toolkit_url('logo.png');
    array_unshift($m, MakeTopMenu(
        'root',
        '<img src="' . $logo . '" style="margin:-3px 2px 0 -2px;vertical-align:middle;width:16px;"> 拓展工具箱',
        exyone_toolkit_url('main.php'),
        '_self',
        'topmenu_exyone_toolkit'
    ));
}

function exyone_toolkit_hooks_left_menu(&$m)
{
    if (exyone_toolkit_cfg_module_enabled('database_console')) {
        $m[] = MakeLeftMenu('root', '数据管理', exyone_toolkit_tools_url('database'), 'nav_exyone_toolkit_database', 'aExtraApiDatabase', exyone_toolkit_url('core/assets/database.png'));
    }
    if (exyone_toolkit_cfg_module_enabled('file_explorer')) {
        $m[] = MakeLeftMenu('root', '文件管理', exyone_toolkit_tools_url('files'), 'nav_exyone_toolkit_files', 'aExtraApiFiles', exyone_toolkit_url('core/assets/files.png'));
    }
    $m[] = MakeLeftMenu('root', '工具设置', exyone_toolkit_settings_url(), 'nav_exyone_toolkit_settings', 'aExtraApiSettings', exyone_toolkit_url('logo.png'));
}

function exyone_toolkit_hooks_feed_begin()
{
    if (function_exists('exyone_toolkit_feed_center_begin')) {
        exyone_toolkit_feed_center_begin();
    }
}

function exyone_toolkit_hooks_feed_end(&$rss2 = null)
{
    if (function_exists('exyone_toolkit_feed_center_end')) {
        exyone_toolkit_feed_center_end($rss2);
    }
}

function exyone_toolkit_hooks_cmd_ajax($src)
{
    if (function_exists('exyone_toolkit_feed_center_ajax') && $src === 'exyone_toolkit_feed_center') {
        exyone_toolkit_feed_center_ajax();
    }
}

function exyone_toolkit_hooks_view_post(&$template)
{
    $order = array('text_formatter', 'image_thumbnails', 'content_insights');
    foreach ($order as $module) {
        if (!exyone_toolkit_cfg_module_enabled($module)) {
            continue;
        }
        $fn = 'exyone_toolkit_' . $module . '_apply_post';
        if (function_exists($fn)) {
            call_user_func_array($fn, array(&$template));
        }
    }
}

function exyone_toolkit_hooks_view_list(&$template)
{
    if (exyone_toolkit_cfg_module_enabled('content_insights') && function_exists('exyone_toolkit_content_insights_apply_list')) {
        call_user_func_array('exyone_toolkit_content_insights_apply_list', array(&$template));
    }
}

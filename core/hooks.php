<?php
/**
 * Extra API 统一钩子调度
 * 所有 Filter_Plugin_* 只在内核注册一次，再按需分发到模块。
 */

function exyone_extra_api_hooks_register()
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    Add_Filter_Plugin('Filter_Plugin_Zbp_MakeTemplatetags', 'exyone_extra_api_hooks_make_tags');
    Add_Filter_Plugin('Filter_Plugin_Admin_Header', 'exyone_extra_api_hooks_admin_header');
    Add_Filter_Plugin('Filter_Plugin_Admin_Footer', 'exyone_extra_api_hooks_admin_footer');
    Add_Filter_Plugin('Filter_Plugin_Admin_TopMenu', 'exyone_extra_api_hooks_top_menu');
    Add_Filter_Plugin('Filter_Plugin_Admin_LeftMenu', 'exyone_extra_api_hooks_left_menu');

    if (exyone_extra_api_cfg_module_enabled('output_optimizer')) {
        Add_Filter_Plugin('Filter_Plugin_Index_Begin', 'exyone_extra_api_hooks_index_begin');
        Add_Filter_Plugin('Filter_Plugin_Index_End', 'exyone_extra_api_hooks_index_end');
    }

    if (exyone_extra_api_cfg_module_enabled('feed_center')) {
        Add_Filter_Plugin('Filter_Plugin_Feed_Begin', 'exyone_extra_api_hooks_feed_begin');
        Add_Filter_Plugin('Filter_Plugin_Feed_End', 'exyone_extra_api_hooks_feed_end');
        Add_Filter_Plugin('Filter_Plugin_Cmd_Ajax', 'exyone_extra_api_hooks_cmd_ajax');
    }

    $contentModules = array('text_formatter', 'media_lightbox', 'image_thumbnails', 'content_insights');
    foreach ($contentModules as $module) {
        if (exyone_extra_api_cfg_module_enabled($module)) {
            Add_Filter_Plugin('Filter_Plugin_ViewPost_Template', 'exyone_extra_api_hooks_view_post');
            Add_Filter_Plugin('Filter_Plugin_ViewList_Template', 'exyone_extra_api_hooks_view_list');
            break;
        }
    }

    if (exyone_extra_api_cfg_module_enabled('site_identity') && exyone_extra_api_cfg_get('site_identity.avatar_enabled', 1) == 1) {
        Add_Filter_Plugin('Filter_Plugin_Member_Avatar', 'exyone_extra_api_hooks_member_avatar');
    }

    if (exyone_extra_api_cfg_module_enabled('id_recycler')) {
        if (exyone_extra_api_cfg_get('id_recycler.post', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Post_Save', 'exyone_extra_api_hooks_id_post');
        }
        if (exyone_extra_api_cfg_get('id_recycler.category', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Category_Save', 'exyone_extra_api_hooks_id_category');
        }
        if (exyone_extra_api_cfg_get('id_recycler.tag', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Tag_Save', 'exyone_extra_api_hooks_id_tag');
        }
        if (exyone_extra_api_cfg_get('id_recycler.comment', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Comment_Save', 'exyone_extra_api_hooks_id_comment');
        }
        if (exyone_extra_api_cfg_get('id_recycler.member', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Member_Save', 'exyone_extra_api_hooks_id_member');
        }
    }
}

function exyone_extra_api_hooks_register_module_assets()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    foreach (exyone_extra_api_cfg_sections() as $section => $def) {
        if ($section === 'system' || !exyone_extra_api_cfg_module_enabled($section)) {
            continue;
        }
        $fn = 'exyone_extra_api_' . $section . '_register_assets';
        if (function_exists($fn)) {
            call_user_func($fn);
        }
    }
}

function exyone_extra_api_hooks_make_tags()
{
    global $zbp;
    exyone_extra_api_hooks_register_module_assets();
    if (isset($zbp->header)) {
        $header = exyone_extra_api_assets_build('header');
        foreach ($header as $line) {
            if (strpos($zbp->header, $line) === false) {
                $zbp->header .= $line . "\r\n";
            }
        }
    }
    if (isset($zbp->footer)) {
        $footer = exyone_extra_api_assets_build('footer');
        foreach ($footer as $line) {
            if (strpos($zbp->footer, $line) === false) {
                $zbp->footer .= $line . "\r\n";
            }
        }
    }
    if (exyone_extra_api_cfg_module_enabled('content_insights') && function_exists('exyone_extra_api_content_insights_make_tags')) {
        exyone_extra_api_content_insights_make_tags();
    }
}

function exyone_extra_api_assets_build($area)
{
    if (empty($GLOBALS['exyone_extra_api_assets'][$area])) {
        return array();
    }
    $lines = array();
    foreach ($GLOBALS['exyone_extra_api_assets'][$area] as $asset) {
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

function exyone_extra_api_hooks_admin_header()
{
    exyone_extra_api_hooks_register_module_assets();
    exyone_extra_api_assets_print('admin_header');
}

function exyone_extra_api_hooks_admin_footer()
{
    exyone_extra_api_assets_print('admin_footer');
}

function exyone_extra_api_hooks_top_menu(&$m)
{
    $logo = exyone_extra_api_url('logo.png');
    array_unshift($m, MakeTopMenu(
        'root',
        '<img src="' . $logo . '" style="margin:-3px 2px 0 -2px;vertical-align:middle;width:16px;"> 拓展工具箱',
        exyone_extra_api_url('main.php'),
        '_self',
        'topmenu_exyone_extra_api'
    ));
}

function exyone_extra_api_hooks_left_menu(&$m)
{
    if (exyone_extra_api_cfg_module_enabled('database_console')) {
        $m[] = MakeLeftMenu('root', '数据管理', exyone_extra_api_tools_url('database'), 'nav_exyone_extra_api_database', 'aExtraApiDatabase', exyone_extra_api_url('core/assets/database.png'));
    }
    if (exyone_extra_api_cfg_module_enabled('file_explorer')) {
        $m[] = MakeLeftMenu('root', '文件管理', exyone_extra_api_tools_url('files'), 'nav_exyone_extra_api_files', 'aExtraApiFiles', exyone_extra_api_url('core/assets/files.png'));
    }
    $m[] = MakeLeftMenu('root', '工具设置', exyone_extra_api_settings_url(), 'nav_exyone_extra_api_settings', 'aExtraApiSettings', exyone_extra_api_url('logo.png'));
}

function exyone_extra_api_hooks_index_begin()
{
    if (function_exists('exyone_extra_api_output_optimizer_begin')) {
        exyone_extra_api_output_optimizer_begin();
    }
}

function exyone_extra_api_hooks_index_end()
{
    if (function_exists('exyone_extra_api_output_optimizer_end')) {
        exyone_extra_api_output_optimizer_end();
    }
}

function exyone_extra_api_hooks_feed_begin()
{
    if (function_exists('exyone_extra_api_feed_center_begin')) {
        exyone_extra_api_feed_center_begin();
    }
}

function exyone_extra_api_hooks_feed_end(&$rss2 = null)
{
    if (function_exists('exyone_extra_api_feed_center_end')) {
        exyone_extra_api_feed_center_end($rss2);
    }
}

function exyone_extra_api_hooks_cmd_ajax($src)
{
    if (function_exists('exyone_extra_api_feed_center_ajax') && $src === 'exyone_extra_api_feed_center') {
        exyone_extra_api_feed_center_ajax();
    }
}

function exyone_extra_api_hooks_view_post(&$template)
{
    $order = array('text_formatter', 'media_lightbox', 'image_thumbnails', 'content_insights');
    foreach ($order as $module) {
        if (!exyone_extra_api_cfg_module_enabled($module)) {
            continue;
        }
        $fn = 'exyone_extra_api_' . $module . '_apply_post';
        if (function_exists($fn)) {
            call_user_func_array($fn, array(&$template));
        }
    }
}

function exyone_extra_api_hooks_view_list(&$template)
{
    if (exyone_extra_api_cfg_module_enabled('content_insights') && function_exists('exyone_extra_api_content_insights_apply_list')) {
        call_user_func_array('exyone_extra_api_content_insights_apply_list', array(&$template));
    }
}

function exyone_extra_api_hooks_member_avatar($member)
{
    if (function_exists('exyone_extra_api_site_identity_avatar')) {
        return exyone_extra_api_site_identity_avatar($member);
    }
    return null;
}

function exyone_extra_api_hooks_id_post($post)
{
    if (function_exists('exyone_extra_api_id_recycler_apply')) {
        exyone_extra_api_id_recycler_apply($post, 'Post');
    }
}

function exyone_extra_api_hooks_id_category($cate)
{
    if (function_exists('exyone_extra_api_id_recycler_apply')) {
        exyone_extra_api_id_recycler_apply($cate, 'Category');
    }
}

function exyone_extra_api_hooks_id_tag($tag)
{
    if (function_exists('exyone_extra_api_id_recycler_apply')) {
        exyone_extra_api_id_recycler_apply($tag, 'Tag');
    }
}

function exyone_extra_api_hooks_id_comment($cmt)
{
    if (function_exists('exyone_extra_api_id_recycler_apply')) {
        exyone_extra_api_id_recycler_apply($cmt, 'Comment');
    }
}

function exyone_extra_api_hooks_id_member($member)
{
    if (function_exists('exyone_extra_api_id_recycler_apply')) {
        exyone_extra_api_id_recycler_apply($member, 'Member');
    }
}

<?php
/**
 * Extra API 统一钩子调度
 * 所有 Filter_Plugin_* 只在内核注册一次，再按需分发到模块。
 */

function extra_api_hooks_register()
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    Add_Filter_Plugin('Filter_Plugin_Zbp_MakeTemplatetags', 'extra_api_hooks_make_tags');
    Add_Filter_Plugin('Filter_Plugin_Admin_Header', 'extra_api_hooks_admin_header');
    Add_Filter_Plugin('Filter_Plugin_Admin_Footer', 'extra_api_hooks_admin_footer');
    Add_Filter_Plugin('Filter_Plugin_Admin_TopMenu', 'extra_api_hooks_top_menu');
    Add_Filter_Plugin('Filter_Plugin_Admin_LeftMenu', 'extra_api_hooks_left_menu');

    if (extra_api_cfg_module_enabled('output_optimizer')) {
        Add_Filter_Plugin('Filter_Plugin_Index_Begin', 'extra_api_hooks_index_begin');
        Add_Filter_Plugin('Filter_Plugin_Index_End', 'extra_api_hooks_index_end');
    }

    if (extra_api_cfg_module_enabled('feed_center')) {
        Add_Filter_Plugin('Filter_Plugin_Feed_Begin', 'extra_api_hooks_feed_begin');
        Add_Filter_Plugin('Filter_Plugin_Feed_End', 'extra_api_hooks_feed_end');
        Add_Filter_Plugin('Filter_Plugin_Cmd_Ajax', 'extra_api_hooks_cmd_ajax');
    }

    $contentModules = array('text_formatter', 'media_lightbox', 'image_thumbnails', 'content_insights');
    foreach ($contentModules as $module) {
        if (extra_api_cfg_module_enabled($module)) {
            Add_Filter_Plugin('Filter_Plugin_ViewPost_Template', 'extra_api_hooks_view_post');
            Add_Filter_Plugin('Filter_Plugin_ViewList_Template', 'extra_api_hooks_view_list');
            break;
        }
    }

    if (extra_api_cfg_module_enabled('site_identity') && extra_api_cfg_get('site_identity.avatar_enabled', 1) == 1) {
        Add_Filter_Plugin('Filter_Plugin_Member_Avatar', 'extra_api_hooks_member_avatar');
    }

    if (extra_api_cfg_module_enabled('id_recycler')) {
        if (extra_api_cfg_get('id_recycler.post', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Post_Save', 'extra_api_hooks_id_post');
        }
        if (extra_api_cfg_get('id_recycler.category', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Category_Save', 'extra_api_hooks_id_category');
        }
        if (extra_api_cfg_get('id_recycler.tag', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Tag_Save', 'extra_api_hooks_id_tag');
        }
        if (extra_api_cfg_get('id_recycler.comment', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Comment_Save', 'extra_api_hooks_id_comment');
        }
        if (extra_api_cfg_get('id_recycler.member', 0) == 1) {
            Add_Filter_Plugin('Filter_Plugin_Member_Save', 'extra_api_hooks_id_member');
        }
    }
}

function extra_api_hooks_register_module_assets()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    foreach (extra_api_cfg_sections() as $section => $def) {
        if ($section === 'system' || !extra_api_cfg_module_enabled($section)) {
            continue;
        }
        $fn = 'extra_api_' . $section . '_register_assets';
        if (function_exists($fn)) {
            call_user_func($fn);
        }
    }
}

function extra_api_hooks_make_tags()
{
    global $zbp;
    extra_api_hooks_register_module_assets();
    if (isset($zbp->header)) {
        $header = extra_api_assets_build('header');
        foreach ($header as $line) {
            if (strpos($zbp->header, $line) === false) {
                $zbp->header .= $line . "\r\n";
            }
        }
    }
    if (isset($zbp->footer)) {
        $footer = extra_api_assets_build('footer');
        foreach ($footer as $line) {
            if (strpos($zbp->footer, $line) === false) {
                $zbp->footer .= $line . "\r\n";
            }
        }
    }
    if (extra_api_cfg_module_enabled('content_insights') && function_exists('extra_api_content_insights_make_tags')) {
        extra_api_content_insights_make_tags();
    }
}

function extra_api_assets_build($area)
{
    if (empty($GLOBALS['extra_api_assets'][$area])) {
        return array();
    }
    $lines = array();
    foreach ($GLOBALS['extra_api_assets'][$area] as $asset) {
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

function extra_api_hooks_admin_header()
{
    extra_api_hooks_register_module_assets();
    extra_api_assets_print('admin_header');
}

function extra_api_hooks_admin_footer()
{
    extra_api_assets_print('admin_footer');
}

function extra_api_hooks_top_menu(&$m)
{
    $logo = extra_api_url('logo.png');
    array_unshift($m, MakeTopMenu(
        'root',
        '<img src="' . $logo . '" style="margin:-3px 2px 0 -2px;vertical-align:middle;width:16px;"> 拓展工具箱',
        extra_api_url('main.php'),
        '_self',
        'topmenu_extra_api'
    ));
}

function extra_api_hooks_left_menu(&$m)
{
    if (extra_api_cfg_module_enabled('database_console')) {
        $m[] = MakeLeftMenu('root', '数据管理', extra_api_tools_url('database'), 'nav_extra_api_database', 'aExtraApiDatabase', extra_api_url('core/assets/database.png'));
    }
    if (extra_api_cfg_module_enabled('file_explorer')) {
        $m[] = MakeLeftMenu('root', '文件管理', extra_api_tools_url('files'), 'nav_extra_api_files', 'aExtraApiFiles', extra_api_url('core/assets/files.png'));
    }
    $m[] = MakeLeftMenu('root', '工具设置', extra_api_settings_url(), 'nav_extra_api_settings', 'aExtraApiSettings', extra_api_url('logo.png'));
}

function extra_api_hooks_index_begin()
{
    if (function_exists('extra_api_output_optimizer_begin')) {
        extra_api_output_optimizer_begin();
    }
}

function extra_api_hooks_index_end()
{
    if (function_exists('extra_api_output_optimizer_end')) {
        extra_api_output_optimizer_end();
    }
}

function extra_api_hooks_feed_begin()
{
    if (function_exists('extra_api_feed_center_begin')) {
        extra_api_feed_center_begin();
    }
}

function extra_api_hooks_feed_end(&$rss2 = null)
{
    if (function_exists('extra_api_feed_center_end')) {
        extra_api_feed_center_end($rss2);
    }
}

function extra_api_hooks_cmd_ajax($src)
{
    if (function_exists('extra_api_feed_center_ajax') && $src === 'extra_api_feed_center') {
        extra_api_feed_center_ajax();
    }
}

function extra_api_hooks_view_post(&$template)
{
    $order = array('text_formatter', 'media_lightbox', 'image_thumbnails', 'content_insights');
    foreach ($order as $module) {
        if (!extra_api_cfg_module_enabled($module)) {
            continue;
        }
        $fn = 'extra_api_' . $module . '_apply_post';
        if (function_exists($fn)) {
            call_user_func_array($fn, array(&$template));
        }
    }
}

function extra_api_hooks_view_list(&$template)
{
    if (extra_api_cfg_module_enabled('content_insights') && function_exists('extra_api_content_insights_apply_list')) {
        call_user_func_array('extra_api_content_insights_apply_list', array(&$template));
    }
}

function extra_api_hooks_member_avatar($member)
{
    if (function_exists('extra_api_site_identity_avatar')) {
        return extra_api_site_identity_avatar($member);
    }
    return null;
}

function extra_api_hooks_id_post($post)
{
    if (function_exists('extra_api_id_recycler_apply')) {
        extra_api_id_recycler_apply($post, 'Post');
    }
}

function extra_api_hooks_id_category($cate)
{
    if (function_exists('extra_api_id_recycler_apply')) {
        extra_api_id_recycler_apply($cate, 'Category');
    }
}

function extra_api_hooks_id_tag($tag)
{
    if (function_exists('extra_api_id_recycler_apply')) {
        extra_api_id_recycler_apply($tag, 'Tag');
    }
}

function extra_api_hooks_id_comment($cmt)
{
    if (function_exists('extra_api_id_recycler_apply')) {
        extra_api_id_recycler_apply($cmt, 'Comment');
    }
}

function extra_api_hooks_id_member($member)
{
    if (function_exists('extra_api_id_recycler_apply')) {
        extra_api_id_recycler_apply($member, 'Member');
    }
}

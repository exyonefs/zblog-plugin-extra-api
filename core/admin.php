<?php
/**
 * Extra API 统一后台壳
 */

function exyone_extra_api_admin_check()
{
    global $zbp;
    if (!$zbp->CheckRights('root')) {
        $zbp->ShowError(6);
        die();
    }
    if (!$zbp->CheckPlugin('exyone_extra_api')) {
        $zbp->ShowError(48);
        die();
    }
}

function exyone_extra_api_admin_path()
{
    global $zbp, $blogpath;
    if (isset($blogpath) && $blogpath !== '') {
        $base = rtrim($blogpath, '/\\');
        if (is_dir($base . '/zb_system/admin')) {
            return $base . '/zb_system/admin/';
        }
        if (is_dir($base . '/admin')) {
            return $base . '/admin/';
        }
    }
    return rtrim($zbp->path, '/\\') . '/zb_system/admin/';
}

/**
 * 初始化 Z-Blog 后台模板依赖的全局变量值。
 * 注意：global 声明必须在真正 require 模板的函数里再写一次，
 * 否则 admin_header.php 仍然处于没有这些局部变量的作用域中。
 */
function exyone_extra_api_admin_prepare_scope($title)
{
    global $zbp, $bloghost, $blogname, $blogsubname, $blogtitle, $blogversion;
    global $lang, $option, $action;

    if (!isset($bloghost) || $bloghost === '') {
        $bloghost = rtrim($zbp->host, '/') . '/';
    }
    if (!isset($blogname) || $blogname === '') {
        $blogname = $zbp->name;
    }
    if (!isset($blogsubname) || $blogsubname === '') {
        $blogsubname = isset($zbp->subname) ? $zbp->subname : '';
    }
    if (!isset($blogversion) || $blogversion === '') {
        $blogversion = defined('ZC_VERSION_DISPLAY') ? ZC_VERSION_DISPLAY : '';
    }
    if (!isset($lang) || !is_array($lang) || empty($lang)) {
        $lang = isset($zbp->lang) && is_array($zbp->lang) ? $zbp->lang : array();
    }
    if (!isset($lang['lang_bcp47']) || $lang['lang_bcp47'] === '') {
        $lang['lang_bcp47'] = 'zh-CN';
    }
    if (!isset($lang['msg']) || !is_array($lang['msg'])) {
        $lang['msg'] = array();
    }
    if (!isset($lang['msg']['error_load_js']) || $lang['msg']['error_load_js'] === '') {
        $lang['msg']['error_load_js'] = '后台脚本加载失败，是否查看帮助？';
    }
    if (!isset($lang['offical_urls']) || !is_array($lang['offical_urls'])) {
        $lang['offical_urls'] = array();
    }
    if (!isset($lang['offical_urls']['more_help']) || $lang['offical_urls']['more_help'] === '') {
        $lang['offical_urls']['more_help'] = 'https://www.zblogcn.com/';
    }
    if (!isset($option) || !is_array($option)) {
        $option = isset($zbp->option) && is_array($zbp->option) ? $zbp->option : array();
    }
    if (!isset($action) || $action === '') {
        $action = 'root';
    }
    $blogtitle = $title;
    $GLOBALS['blogtitle'] = $title;
}

function exyone_extra_api_admin_header($title)
{
    global $zbp, $blogpath, $bloghost, $blogname, $blogsubname, $blogtitle;
    global $blogtheme, $blogstyle, $blogversion, $lang, $option, $action, $cookiespath;

    exyone_extra_api_admin_check();
    exyone_extra_api_admin_prepare_scope($title);
    exyone_extra_api_assets_register(
        'exyone-extra-api-admin-css',
        'css',
        exyone_extra_api_url('assets/dashboard.css'),
        'admin_header'
    );

    $adminPath = exyone_extra_api_admin_path();
    require $adminPath . 'admin_header.php';
    require $adminPath . 'admin_top.php';

    /* 把 Z-Blog 顶部提示改成屏幕中央弹窗，并且只保留一个关闭按钮 */
    echo '<script type="text/javascript">' . "\r\n"
        . '(function(){'
        . 'function init(){'
        . 'var hs=document.querySelectorAll(".hint"),h=null;'
        . 'for(var i=0;i<hs.length;i++){if(hs[i].offsetParent!==null){h=hs[i];break;}}'
        . 'if(!h){h=document.getElementById("divHint");}'
        . 'if(!h||h.getAttribute("data-exyone-extra-api-hint")){return;}'
        . 'h.setAttribute("data-exyone-extra-api-hint","1");'
        . 'h.className=h.className?h.className+" exyone-extra-api-hint-modal":"exyone-extra-api-hint-modal";'
        . 'var host=h.parentNode;'
        . 'if(host&&host.id==="divHint"&&host!==h){'
        . 'host.className=host.className?host.className+" exyone-extra-api-hint-host":"exyone-extra-api-hint-host";}'
        . 'var b=document.createElement("button");'
        . 'b.type="button";b.className="exyone-extra-api-hint-close";b.innerHTML="&times;";'
        . 'b.title="关闭提示";b.setAttribute("aria-label","关闭提示");'
        . 'b.onclick=function(){h.style.display="none";};'
        . 'h.appendChild(b);}'
        . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init);}else{init();}'
        . '})();'
        . "\r\n" . '</script>' . "\r\n";
}

function exyone_extra_api_admin_footer()
{
    global $zbp, $blogpath, $bloghost, $blogname, $blogsubname, $blogtitle;
    global $blogtheme, $blogstyle, $blogversion, $lang, $option, $action, $cookiespath;

    $adminPath = exyone_extra_api_admin_path();
    require $adminPath . 'admin_footer.php';
    RunTime();
}

function exyone_extra_api_admin_tabs($active)
{
    $sections = exyone_extra_api_cfg_sections();
    echo '<div class="exyone-extra-api-tabs">';
    foreach ($sections as $key => $section) {
        if ($key === 'system') {
            continue;
        }
        $class = $key === $active ? ' exyone-extra-api-tab-active' : '';
        echo '<a class="exyone-extra-api-tab' . $class . '" href="' . exyone_extra_api_settings_url($key) . '">' . htmlspecialchars($section['label'], ENT_QUOTES, 'UTF-8') . '</a>';
    }
    echo '</div>';
}

function exyone_extra_api_admin_hint($message, $type = 'good')
{
    global $zbp;
    if (method_exists($zbp, 'SetHint')) {
        $zbp->SetHint($type, $message);
    } elseif (method_exists($zbp, 'ShowHint')) {
        $zbp->ShowHint($type, $message);
    }
}

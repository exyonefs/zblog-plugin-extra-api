<?php
/**
 * 图片缩略图模块：移植旧 sf_img1，配置统一走 extra_api_cfg_get('image_thumbnails.*')。
 * 兼容 PHP 5.6。
 */

require_once dirname(__FILE__) . '/thumbHander.php';
require_once dirname(__FILE__) . '/sf_img1.php';

function extra_api_image_thumbnails_register_assets()
{
    // 缩略图通过 pic.php 按需输出，无需注册前端资源。
}

function extra_api_image_thumbnails_config()
{
    return array(
        'version'   => extra_api_cfg_get('image_thumbnails.version', '1.0'),
        'checkhost' => extra_api_cfg_get('image_thumbnails.checkhost', 0),
        'on'        => extra_api_cfg_get('image_thumbnails.on', 1),
        'otherurl'  => extra_api_cfg_get('image_thumbnails.otherurl', ''),
        'changeurl' => extra_api_cfg_get('image_thumbnails.changeurl', 0),
        'aucode'    => extra_api_cfg_get('image_thumbnails.aucode', ''),
    );
}

function extra_api_image_thumbnails_thumb_url($src, $width = 0, $height = 0, $cuttype = 0)
{
    if (!class_exists('ExtraApi_ImageThumbnails', false)) {
        return $src;
    }
    return ExtraApi_ImageThumbnails::getPicUrlBy($src, (int)$width, (int)$height, (int)$cuttype);
}

function extra_api_image_thumbnails_attr_int($tag, $name)
{
    if (preg_match('/\b' . preg_quote($name, '/') . '\s*=\s*(["\'])([0-9]+)\1/i', $tag, $matches)) {
        return (int)$matches[2];
    }
    return 0;
}

function extra_api_image_thumbnails_is_bmp($url)
{
    return ExtraApi_ImageThumbnails::endWith(trim($url), 'bmp')
        || ExtraApi_ImageThumbnails::endWith(trim($url), 'BMP');
}

/**
 * 按配置扫描正文 <img>，把 src 替换为缩略图 URL，并返回全部缩略图 URL。
 * width/height 优先取 img 标签上的同名属性，缺省为 0。
 */
function extra_api_image_thumbnails_replace_content($content)
{
    $pics = array();
    if ($content === null || $content === '') {
        return array($content, $pics);
    }
    if (extra_api_cfg_get('image_thumbnails.on', 1) != 1) {
        return array($content, $pics);
    }

    $content = preg_replace_callback(
        '/<img\b[^>]*>/i',
        function ($matches) use (&$pics) {
            return extra_api_image_thumbnails_replace_tag($matches, $pics);
        },
        $content
    );
    return array($content, $pics);
}

/**
 * preg_replace_callback 的单标签处理器，同时收集缩略图 URL。
 */
function extra_api_image_thumbnails_replace_tag($matches, &$pics)
{
    $tag = $matches[0];
    if (!preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $tag, $srcMatch)) {
        return $tag;
    }
    $src = trim($srcMatch[2]);
    if ($src === '' || extra_api_image_thumbnails_is_bmp($src)) {
        return $tag;
    }
    $width = extra_api_image_thumbnails_attr_int($tag, 'width');
    $height = extra_api_image_thumbnails_attr_int($tag, 'height');
    $thumb = extra_api_image_thumbnails_thumb_url($src, $width, $height, 0);
    if ($thumb === $src) {
        return $tag;
    }
    $pics[] = $thumb;
    $quoted = htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8');
    $newTag = preg_replace('/\bsrc\s*=\s*(["\'])(.*?)\1/i', 'src="' . str_replace('$', '\\$', $quoted) . '"', $tag, 1);
    return $newTag === null ? $tag : $newTag;
}

function extra_api_image_thumbnails_apply_post(&$template)
{
    if (!extra_api_cfg_module_enabled('image_thumbnails')) {
        return;
    }
    if (!is_object($template) || !method_exists($template, 'GetTags')) {
        return;
    }
    $article = $template->GetTags('article');
    if (empty($article) || !is_object($article) || !isset($article->Content)) {
        return;
    }
    $result = extra_api_image_thumbnails_replace_content($article->Content);
    $article->Content = $result[0];
    $pics = $result[1];

    if (method_exists($template, 'SetTags')) {
        $first = count($pics) > 0 ? $pics[0] : null;
        $template->SetTags('extra_api_image_thumbnails', $pics);
        $template->SetTags('extra_api_image_thumbnails_count', count($pics));
        $template->SetTags('extra_api_image_thumbnails_first', $first);
        // 兼容旧 sf_img1 主题模板标签。
        $template->SetTags('sf_img', $pics);
        $template->SetTags('sf_img_count', count($pics));
        $template->SetTags('sf_img_first', $first);
    }
}

function extra_api_image_thumbnails_param($key, $default = null)
{
    if (function_exists('extra_api_api_param')) {
        return extra_api_api_param($key, $default);
    }
    if (isset($_POST[$key])) {
        return $_POST[$key];
    }
    if (isset($_GET[$key])) {
        return $_GET[$key];
    }
    return $default;
}

function extra_api_image_thumbnails_api_thumb()
{
    $src = extra_api_image_thumbnails_param('src', '');
    if ($src === null || $src === '') {
        return array('ok' => false, 'error' => 'src required');
    }
    $width = (int)extra_api_image_thumbnails_param('width', 0);
    $height = (int)extra_api_image_thumbnails_param('height', 0);
    $cuttype = (int)extra_api_image_thumbnails_param('cuttype', 0);
    return array(
        'ok'  => true,
        'url' => extra_api_image_thumbnails_thumb_url($src, $width, $height, $cuttype),
    );
}

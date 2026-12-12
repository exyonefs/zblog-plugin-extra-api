<?php
/**
 * 图片缩略图模块：移植旧 sf_img1，配置统一走 exyone_extra_api_cfg_get('image_thumbnails.*')。
 * 兼容 PHP 5.6。
 */

require_once dirname(__FILE__) . '/thumbHander.php';
require_once dirname(__FILE__) . '/sf_img1.php';

function exyone_extra_api_image_thumbnails_register_assets()
{
    // 缩略图通过 pic.php 按需输出，无需注册前端资源。
}

function exyone_extra_api_image_thumbnails_config()
{
    return array(
        'version'   => exyone_extra_api_cfg_get('image_thumbnails.version', '1.0'),
        'checkhost' => exyone_extra_api_cfg_get('image_thumbnails.checkhost', 0),
        'on'        => exyone_extra_api_cfg_get('image_thumbnails.on', 1),
        'otherurl'  => exyone_extra_api_cfg_get('image_thumbnails.otherurl', ''),
        'changeurl' => exyone_extra_api_cfg_get('image_thumbnails.changeurl', 0),
        'aucode'    => exyone_extra_api_cfg_get('image_thumbnails.aucode', ''),
    );
}

function exyone_extra_api_image_thumbnails_thumb_url($src, $width = 0, $height = 0, $cuttype = 0)
{
    if (!class_exists('ExtraApi_ImageThumbnails', false)) {
        return $src;
    }
    return ExtraApi_ImageThumbnails::getPicUrlBy($src, (int)$width, (int)$height, (int)$cuttype);
}

function exyone_extra_api_image_thumbnails_attr_int($tag, $name)
{
    if (preg_match('/\b' . preg_quote($name, '/') . '\s*=\s*(["\'])([0-9]+)\1/i', $tag, $matches)) {
        return (int)$matches[2];
    }
    return 0;
}

function exyone_extra_api_image_thumbnails_is_bmp($url)
{
    return ExtraApi_ImageThumbnails::endWith(trim($url), 'bmp')
        || ExtraApi_ImageThumbnails::endWith(trim($url), 'BMP');
}

/**
 * 按配置扫描正文 <img>，把 src 替换为缩略图 URL，并返回全部缩略图 URL。
 * width/height 优先取 img 标签上的同名属性，缺省为 0。
 */
function exyone_extra_api_image_thumbnails_replace_content($content)
{
    $pics = array();
    if ($content === null || $content === '') {
        return array($content, $pics);
    }
    if (exyone_extra_api_cfg_get('image_thumbnails.on', 1) != 1) {
        return array($content, $pics);
    }

    $content = preg_replace_callback(
        '/<img\b[^>]*>/i',
        function ($matches) use (&$pics) {
            return exyone_extra_api_image_thumbnails_replace_tag($matches, $pics);
        },
        $content
    );
    return array($content, $pics);
}

/**
 * preg_replace_callback 的单标签处理器，同时收集缩略图 URL。
 */
function exyone_extra_api_image_thumbnails_replace_tag($matches, &$pics)
{
    $tag = $matches[0];
    if (!preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $tag, $srcMatch)) {
        return $tag;
    }
    $src = trim($srcMatch[2]);
    if ($src === '' || exyone_extra_api_image_thumbnails_is_bmp($src)) {
        return $tag;
    }
    $width = exyone_extra_api_image_thumbnails_attr_int($tag, 'width');
    $height = exyone_extra_api_image_thumbnails_attr_int($tag, 'height');
    $thumb = exyone_extra_api_image_thumbnails_thumb_url($src, $width, $height, 0);
    if ($thumb === $src) {
        return $tag;
    }
    $pics[] = $thumb;
    $quoted = htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8');
    $newTag = preg_replace('/\bsrc\s*=\s*(["\'])(.*?)\1/i', 'src="' . str_replace('$', '\\$', $quoted) . '"', $tag, 1);
    return $newTag === null ? $tag : $newTag;
}

function exyone_extra_api_image_thumbnails_apply_post(&$template)
{
    if (!exyone_extra_api_cfg_module_enabled('image_thumbnails')) {
        return;
    }
    if (!is_object($template) || !method_exists($template, 'GetTags')) {
        return;
    }
    $article = $template->GetTags('article');
    if (empty($article) || !is_object($article) || !isset($article->Content)) {
        return;
    }
    $result = exyone_extra_api_image_thumbnails_replace_content($article->Content);
    $article->Content = $result[0];
    $pics = $result[1];

    if (method_exists($template, 'SetTags')) {
        $first = count($pics) > 0 ? $pics[0] : null;
        $template->SetTags('exyone_extra_api_image_thumbnails', $pics);
        $template->SetTags('exyone_extra_api_image_thumbnails_count', count($pics));
        $template->SetTags('exyone_extra_api_image_thumbnails_first', $first);
        // 兼容旧 sf_img1 主题模板标签。
        $template->SetTags('sf_img', $pics);
        $template->SetTags('sf_img_count', count($pics));
        $template->SetTags('sf_img_first', $first);
    }
}

function exyone_extra_api_image_thumbnails_param($key, $default = null)
{
    if (function_exists('exyone_extra_api_api_param')) {
        return exyone_extra_api_api_param($key, $default);
    }
    if (isset($_POST[$key])) {
        return $_POST[$key];
    }
    if (isset($_GET[$key])) {
        return $_GET[$key];
    }
    return $default;
}

function exyone_extra_api_image_thumbnails_api_thumb()
{
    $src = exyone_extra_api_image_thumbnails_param('src', '');
    if ($src === null || $src === '') {
        return array('ok' => false, 'error' => 'src required');
    }
    $width = (int)exyone_extra_api_image_thumbnails_param('width', 0);
    $height = (int)exyone_extra_api_image_thumbnails_param('height', 0);
    $cuttype = (int)exyone_extra_api_image_thumbnails_param('cuttype', 0);
    return array(
        'ok'  => true,
        'url' => exyone_extra_api_image_thumbnails_thumb_url($src, $width, $height, $cuttype),
    );
}

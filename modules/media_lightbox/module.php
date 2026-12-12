<?php
/**
 * 媒体灯箱模块：移植旧 fancybox 的注入与正文图片包裹逻辑。
 * 配置统一走 exyone_extra_api_cfg_get('media_lightbox.*')，兼容 PHP 5.6。
 */

function exyone_extra_api_media_lightbox_gallery()
{
    $gallery = trim((string)exyone_extra_api_cfg_get('media_lightbox.gallery', 'images'));
    if ($gallery === '') {
        return 'images';
    }
    return preg_replace('/[^A-Za-z0-9_\-]/', '-', $gallery);
}

function exyone_extra_api_media_lightbox_selector()
{
    $selector = trim((string)exyone_extra_api_cfg_get('media_lightbox.selector', 'img'));
    return $selector === '' ? 'img' : $selector;
}

function exyone_extra_api_media_lightbox_register_assets()
{
    if (!exyone_extra_api_cfg_module_enabled('media_lightbox') || !function_exists('exyone_extra_api_assets_register')) {
        return;
    }

    $css = function_exists('exyone_extra_api_vendor_url') ? exyone_extra_api_vendor_url('fancybox/fancybox.css') : '';
    $js = function_exists('exyone_extra_api_vendor_url') ? exyone_extra_api_vendor_url('fancybox/fancybox.js') : '';
    exyone_extra_api_assets_register('media-lightbox-css', 'css', $css, 'header', array());
    exyone_extra_api_assets_register('media-lightbox-js', 'js', $js, 'header', array('jquery'));

    $galleryJson = json_encode(exyone_extra_api_media_lightbox_gallery());
    $init = "jQuery(document).ready(function(){jQuery('.fancybox[data-fancybox=" . $galleryJson . "]').fancybox();});";
    exyone_extra_api_assets_register('media-lightbox-init', 'inline', $init, 'footer', array('jquery', 'media-lightbox-js'));
}

function exyone_extra_api_media_lightbox_tag_matches_selector($tag, $selector)
{
    $selector = trim($selector);
    if ($selector === '' || strtolower($selector) === 'img') {
        return true;
    }
    if (substr($selector, 0, 1) === '.') {
        $class = substr($selector, 1);
        if (!preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/i', $tag, $matches)) {
            return false;
        }
        return (bool)preg_match('/(^|\s)' . preg_quote($class, '/') . '(\s|$)/i', $matches[2]);
    }
    if (substr($selector, 0, 1) === '#') {
        $id = substr($selector, 1);
        return (bool)preg_match('/\bid\s*=\s*(["\'])' . preg_quote($id, '/') . '\1/i', $tag);
    }
    if (substr($selector, 0, 1) === '[' && substr($selector, -1) === ']') {
        $attr = substr($selector, 1, -1);
        return (bool)preg_match('/\b' . preg_quote($attr, '/') . '\s*=/i', $tag);
    }
    return (bool)preg_match('/\b' . preg_quote($selector, '/') . '\b/i', $tag);
}

function exyone_extra_api_media_lightbox_wrap_tag($matches, $gallery, $selector)
{
    $tag = $matches[0];
    if (!exyone_extra_api_media_lightbox_tag_matches_selector($tag, $selector)) {
        return $tag;
    }

    $quote = $matches[2] === '"' ? '"' : "'";
    $url = $matches[3] . '.' . $matches[4];
    $href = $quote . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . $quote;

    $attrs = $matches[1];
    if (preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/i', $attrs, $classMatch)) {
        $classes = trim($classMatch[2] . ' fancybox');
        $classesHtml = str_replace('$', '\\$', htmlspecialchars($classes, ENT_QUOTES, 'UTF-8'));
        $attrs = preg_replace(
            '/\bclass\s*=\s*(["\'])(.*?)\1/i',
            'class="' . $classesHtml . '"',
            $attrs,
            1
        );
    } else {
        $attrs .= ' class="fancybox"';
    }

    $tail = rtrim($matches[6]);
    if (substr($tail, -1) === '/') {
        $tail = rtrim(substr($tail, 0, -1));
    }
    if ($tail !== '') {
        $tail = ' ' . ltrim($tail);
    }

    return '<a' . $attrs . 'href=' . $href . ' data-fancybox="' . htmlspecialchars($gallery, ENT_QUOTES, 'UTF-8') . '"'
        . $tail . '><img src=' . $href . ' /></a>';
}

function exyone_extra_api_media_lightbox_apply_post(&$template)
{
    if (!exyone_extra_api_cfg_module_enabled('media_lightbox')) {
        return;
    }
    if (!is_object($template) || !method_exists($template, 'GetTags')) {
        return;
    }
    $article = $template->GetTags('article');
    if (empty($article) || !is_object($article) || !isset($article->Content)) {
        return;
    }

    $gallery = exyone_extra_api_media_lightbox_gallery();
    $selector = exyone_extra_api_media_lightbox_selector();
    $pattern = "/<img(.*?)src=('|\")([^>]*).(bmp|gif|jpeg|jpg|png|swf|webp)('|\")(.*?)>/i";
    $content = preg_replace_callback(
        $pattern,
        function ($matches) use ($gallery, $selector) {
            return exyone_extra_api_media_lightbox_wrap_tag($matches, $gallery, $selector);
        },
        $article->Content
    );

    $article->Content = $content;
    if (method_exists($template, 'SetTags')) {
        $template->SetTags('article', $article);
    }
}

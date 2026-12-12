<?php
/**
 * 内容洞察模块：文章/全站字数统计、模板标签与缓存。
 * 由旧 exyone_extra_api/functions.php 移植，不读取旧 Config，所有配置统一走 exyone_extra_api_cfg_get('content_insights.*')。
 * 兼容 PHP 5.6，不使用空合并运算符与 PHP7 类型声明。
 */

function exyone_extra_api_content_insights_register_assets()
{
    // 本模块无需注册前端资源。
}

/* -------------------------------------------------------------------------
 * 配置与缓存
 * ------------------------------------------------------------------------- */

function exyone_extra_api_content_insights_ttl()
{
    $ttl = (int)exyone_extra_api_cfg_get('content_insights.cache_ttl', 3600);
    return $ttl > 0 ? $ttl : 1;
}

function exyone_extra_api_content_insights_show_total_tag()
{
    return exyone_extra_api_cfg_get('content_insights.show_total_tag', 1) == 1;
}

function exyone_extra_api_content_insights_total_cache_key($version = 'release')
{
    return 'total|' . $version;
}

function exyone_extra_api_content_insights_post_cache_key($id, $version, $content)
{
    return 'post|' . md5($id . '|' . $version . '|' . md5($content));
}

/** 清理全站字数缓存，供内容变更后调用。 */
function exyone_extra_api_content_insights_clear_cache($version = 'release')
{
    $key = exyone_extra_api_content_insights_total_cache_key($version);
    exyone_extra_api_cache_delete($key, 'content_insights');
    if (isset($GLOBALS['exyone_extra_api_content_insights_total'])) {
        unset($GLOBALS['exyone_extra_api_content_insights_total'][$version]);
    }
}

/* -------------------------------------------------------------------------
 * 字数统计
 * ------------------------------------------------------------------------- */

function exyone_extra_api_content_insights_utf8_codepoint($char)
{
    if (function_exists('mb_ord')) {
        return mb_ord($char, 'UTF-8');
    }
    $bytes = unpack('C*', $char);
    if (!$bytes) {
        return 0;
    }
    $b1 = $bytes[1];
    if (sizeof($bytes) === 1) {
        return $b1;
    }
    if (sizeof($bytes) === 2) {
        return (($b1 & 0x1F) << 6) | ($bytes[2] & 0x3F);
    }
    if (sizeof($bytes) === 3) {
        return (($b1 & 0x0F) << 12) | (($bytes[2] & 0x3F) << 6) | ($bytes[3] & 0x3F);
    }
    return (($b1 & 0x07) << 18) | (($bytes[2] & 0x3F) << 12) | (($bytes[3] & 0x3F) << 6) | ($bytes[4] & 0x3F);
}

function exyone_extra_api_content_insights_is_cjk($codePoint)
{
    return ($codePoint >= 0x4E00 && $codePoint <= 0x9FFF)
        || ($codePoint >= 0x3400 && $codePoint <= 0x4DBF)
        || ($codePoint >= 0x20000 && $codePoint <= 0x2A6DF)
        || ($codePoint >= 0x2A700 && $codePoint <= 0x2B73F)
        || ($codePoint >= 0x2B740 && $codePoint <= 0x2B81F)
        || ($codePoint >= 0x2B820 && $codePoint <= 0x2CEAF)
        || ($codePoint >= 0x2CEB0 && $codePoint <= 0x2EBEF)
        || ($codePoint >= 0xF900 && $codePoint <= 0xFAFF)
        || ($codePoint >= 0x2F800 && $codePoint <= 0x2FA1F)
        || ($codePoint >= 0x3040 && $codePoint <= 0x309F)
        || ($codePoint >= 0x30A0 && $codePoint <= 0x30FF)
        || ($codePoint >= 0x31F0 && $codePoint <= 0x31FF)
        || ($codePoint >= 0xAC00 && $codePoint <= 0xD7AF)
        || ($codePoint >= 0x1100 && $codePoint <= 0x11FF)
        || ($codePoint >= 0x3130 && $codePoint <= 0x318F);
}

function exyone_extra_api_content_insights_html_to_text($html)
{
    if ($html === null || $html === '') {
        return '';
    }
    $text = preg_replace('#(?is)<(script|style)\b[^>]*>.*?</\1>#', ' ', $html);
    $text = preg_replace('#<[^>]+>#', ' ', $text);
    $text = preg_replace('#&[a-zA-Z0-9\#]+;#', ' ', $text);
    return $text === null ? '' : $text;
}

/** CJK/假名/韩文按码点逐字计数，ASCII 字母数字按连续词计数。 */
function exyone_extra_api_content_insights_count_plain_text($text)
{
    if ($text === null || $text === '') {
        return 0;
    }
    $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if ($chars === false) {
        return 0;
    }
    $count = 0;
    $inWord = false;
    foreach ($chars as $char) {
        $cp = exyone_extra_api_content_insights_utf8_codepoint($char);
        if (exyone_extra_api_content_insights_is_cjk($cp)) {
            $count++;
            $inWord = false;
        } elseif (preg_match('#^[\p{L}\p{N}]$#u', $char)) {
            if (!$inWord) {
                $count++;
                $inWord = true;
            }
        } else {
            $inWord = false;
        }
    }
    return $count;
}

function exyone_extra_api_content_insights_html_word_count($html)
{
    return exyone_extra_api_content_insights_count_plain_text(exyone_extra_api_content_insights_html_to_text($html));
}

function exyone_extra_api_content_insights_post_word_count($post = null, $version = 'release')
{
    global $zbp;
    if ($post === null) {
        $post = isset($GLOBALS['post']) ? $GLOBALS['post'] : null;
    }
    if (is_numeric($post) && isset($zbp) && is_object($zbp) && method_exists($zbp, 'GetPostByID')) {
        $post = $zbp->GetPostByID((int)$post);
    }
    if (!is_object($post) || !isset($post->Content)) {
        return 0;
    }
    $content = (string)$post->Content;
    $id = isset($post->ID) ? $post->ID : 0;
    $key = exyone_extra_api_content_insights_post_cache_key($id, $version, $content);
    $ttl = exyone_extra_api_content_insights_ttl();
    $cached = exyone_extra_api_cache_get($key, $ttl, 'content_insights');
    if ($cached !== null) {
        return (int)$cached;
    }
    $count = exyone_extra_api_content_insights_html_word_count($content);
    exyone_extra_api_cache_set($key, $count, $ttl, 'content_insights');
    return $count;
}

function exyone_extra_api_content_insights_total_word_count($version = 'release')
{
    global $zbp;
    if (!isset($GLOBALS['exyone_extra_api_content_insights_total']) || !is_array($GLOBALS['exyone_extra_api_content_insights_total'])) {
        $GLOBALS['exyone_extra_api_content_insights_total'] = array();
    }
    if (isset($GLOBALS['exyone_extra_api_content_insights_total'][$version])) {
        return (int)$GLOBALS['exyone_extra_api_content_insights_total'][$version];
    }

    $key = exyone_extra_api_content_insights_total_cache_key($version);
    $ttl = exyone_extra_api_content_insights_ttl();
    $cached = exyone_extra_api_cache_get($key, $ttl, 'content_insights');
    if ($cached !== null) {
        $GLOBALS['exyone_extra_api_content_insights_total'][$version] = (int)$cached;
        return (int)$cached;
    }

    $count = 0;
    if (isset($zbp) && is_object($zbp) && method_exists($zbp, 'GetPostList')) {
        $posts = $zbp->GetPostList('*', null, null, 0, null);
        if (is_array($posts)) {
            foreach ($posts as $post) {
                if (is_object($post) && isset($post->Content)) {
                    $count += exyone_extra_api_content_insights_html_word_count($post->Content);
                }
            }
        }
    }
    exyone_extra_api_cache_set($key, $count, $ttl, 'content_insights');
    $GLOBALS['exyone_extra_api_content_insights_total'][$version] = (int)$count;
    return (int)$count;
}

/* -------------------------------------------------------------------------
 * 模板标签与 API
 * ------------------------------------------------------------------------- */

function exyone_extra_api_content_insights_apply_post(&$template)
{
    if (!is_object($template) || !method_exists($template, 'GetTags') || !method_exists($template, 'SetTags')) {
        return;
    }
    $article = $template->GetTags('article');
    if (empty($article) || !is_object($article) || !isset($article->Content)) {
        return;
    }
    $count = exyone_extra_api_content_insights_post_word_count($article);
    $template->SetTags('exyone_extra_api_post_wordcount', $count);
    $template->SetTags('extraapi_post_wordcount', $count);
}

function exyone_extra_api_content_insights_apply_list(&$template)
{
    if (!is_object($template) || !method_exists($template, 'SetTags')) {
        return;
    }
    if (!exyone_extra_api_content_insights_show_total_tag()) {
        return;
    }
    $count = exyone_extra_api_content_insights_total_word_count();
    $template->SetTags('exyone_extra_api_total_wordcount', $count);
    $template->SetTags('extraapi_total_wordcount', $count);
}

function exyone_extra_api_content_insights_make_tags()
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp) || !isset($zbp->template)
        || !is_object($zbp->template) || !method_exists($zbp->template, 'SetTags')) {
        return;
    }
    $version = '1.0.0';
    $zbp->template->SetTags('exyone_extra_api_version', $version);
    $zbp->template->SetTags('extraapi_version', 'zbp-' . $version);

    if (exyone_extra_api_content_insights_show_total_tag()) {
        $count = exyone_extra_api_content_insights_total_word_count();
        $zbp->template->SetTags('exyone_extra_api_total_wordcount', $count);
        $zbp->template->SetTags('extraapi_total_wordcount', $count);
    }
}

function exyone_extra_api_content_insights_api_wordcount()
{
    $html = exyone_extra_api_api_param('html', null);
    if ($html !== null) {
        return array('count' => exyone_extra_api_content_insights_html_word_count($html));
    }
    $text = exyone_extra_api_api_param('text', null);
    if ($text !== null) {
        return array('count' => exyone_extra_api_content_insights_count_plain_text($text));
    }
    $id = exyone_extra_api_api_param('id', null);
    if ($id !== null && $id !== '') {
        return array('count' => exyone_extra_api_content_insights_post_word_count((int)$id));
    }
    return array('count' => exyone_extra_api_content_insights_total_word_count());
}

function exyone_extra_api_content_insights_api_total()
{
    return array('count' => exyone_extra_api_content_insights_total_word_count());
}

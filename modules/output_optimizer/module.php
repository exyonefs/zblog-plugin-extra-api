<?php
/**
 * 输出优化模块：全站唯一的 HTML 压缩输出缓冲管线。
 * 合并旧 HTML_Compression 与 exyone_extra_api 的压缩逻辑，配置统一走 exyone_extra_api_cfg_get()。
 */

function exyone_extra_api_output_optimizer_register_assets()
{
    // 本模块只处理服务端输出，无需注册前端资源。
}

// 是否启用压缩管线
function exyone_extra_api_output_optimizer_enabled()
{
    return exyone_extra_api_cfg_module_enabled('output_optimizer')
        && exyone_extra_api_cfg_get('output_optimizer.minify_enabled', 1) == 1;
}

// Feed 页与排除路径不参与压缩
function exyone_extra_api_output_optimizer_should_skip()
{
    $self = isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '';
    $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    if (exyone_extra_api_cfg_get('output_optimizer.skip_feed', 1) == 1
        && (strpos($self, 'feed.php') !== false || strpos($uri, 'feed.php') !== false)) {
        return true;
    }
    $paths = exyone_extra_api_cfg_get('output_optimizer.exclude_paths', '');
    if (!is_string($paths) || $paths === '') {
        return false;
    }
    foreach (preg_split('/\r\n|\r|\n/', $paths) as $path) {
        $path = trim($path);
        if ($path !== '' && strpos($uri, $path) !== false) {
            return true;
        }
    }
    return false;
}

// 关键词替换：每行 old===new
function exyone_extra_api_output_optimizer_keywords($html)
{
    $raw = exyone_extra_api_cfg_get('output_optimizer.keyword_replace', '');
    if (!is_string($raw) || $raw === '') {
        return $html;
    }
    foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '===') === false) {
            continue;
        }
        $pair = explode('===', $line, 2);
        if ($pair[0] === '') {
            continue;
        }
        $html = str_replace($pair[0], $pair[1], $html);
    }
    return $html;
}

// 内联 CSS 压缩
function exyone_extra_api_output_optimizer_minify_css($css)
{
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    $css = preg_replace('#\s*([{}:;,>])\s*#', '$1', $css);
    $css = preg_replace('#;+#', ';', $css);
    $css = preg_replace('#;\}#', '}', $css);
    return $css === null ? '' : $css;
}

// 内联 JS 压缩
function exyone_extra_api_output_optimizer_minify_js($js)
{
    $js = preg_replace('#/\*.*?\*/#s', '', $js);
    $js = preg_replace('#(?m)^\s*//[^\r\n]*$#', '', $js);
    $js = preg_replace('#\s*([{};,=()])\s*#', '$1', $js);
    return $js === null ? '' : $js;
}

// 普通 HTML 文本压缩
function exyone_extra_api_output_optimizer_minify_text($text)
{
    $text = preg_replace('/[\n\r\t]+/', ' ', $text);
    $text = preg_replace('/[ \f\v]{2,}/', ' ', $text);
    $text = preg_replace('#/\*.*?\*/#s', '', $text);
    $text = preg_replace('#<!--.*?-->#s', '', $text);
    $text = preg_replace('#>\s+<#', '> <', $text);
    return $text === null ? '' : $text;
}

// 主体压缩：先按免压缩块切分，再分别处理
function exyone_extra_api_output_optimizer_minify_html($html)
{
    if (!is_string($html) || $html === '') {
        return $html;
    }
    $pattern = '/(<!--<nocompress>-->.*?<!--<\/nocompress>-->|<nocompress>.*?<\/nocompress>'
        . '|<pre\b[^>]*>.*?<\/pre>|<textarea\b[^>]*>.*?<\/textarea>'
        . '|<style\b[^>]*>.*?<\/style>|<script\b[^>]*>.*?<\/script>)/msi';
    $chunks = preg_split($pattern, $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($chunks === false) {
        return $html;
    }
    $out = '';
    foreach ($chunks as $chunk) {
        if ($chunk === '') {
            continue;
        }
        $lower = strtolower($chunk);
        // 免压缩区块保持原样
        if (substr($lower, 0, 19) === '<!--<nocompress>-->'
            || substr($lower, 0, 12) === '<nocompress>'
            || substr($lower, 0, 4) === '<pre'
            || substr($lower, 0, 9) === '<textarea') {
            $out .= $chunk;
            continue;
        }
        // 含 // 的多行脚本按原样保留，避免破坏行注释
        if (substr($lower, 0, 7) === '<script') {
            if (strpos($chunk, '//') !== false
                && (strpos($chunk, "\n") !== false || strpos($chunk, "\r") !== false)) {
                $out .= $chunk;
                continue;
            }
            if (exyone_extra_api_cfg_get('output_optimizer.minify_js', 1) == 1) {
                $chunk = exyone_extra_api_output_optimizer_minify_js($chunk);
            }
            $out .= exyone_extra_api_output_optimizer_keywords($chunk);
            continue;
        }
        if (substr($lower, 0, 6) === '<style') {
            if (exyone_extra_api_cfg_get('output_optimizer.minify_css', 1) == 1) {
                $chunk = exyone_extra_api_output_optimizer_minify_css($chunk);
            }
            $out .= exyone_extra_api_output_optimizer_keywords($chunk);
            continue;
        }
        $out .= exyone_extra_api_output_optimizer_keywords(exyone_extra_api_output_optimizer_minify_text($chunk));
    }
    return $out;
}

// 开始全站输出缓冲
function exyone_extra_api_output_optimizer_begin()
{
    if (!exyone_extra_api_output_optimizer_enabled() || exyone_extra_api_output_optimizer_should_skip()) {
        return;
    }
    if (!empty($GLOBALS['exyone_extra_api_output_optimizer_active'])) {
        return;
    }
    $GLOBALS['exyone_extra_api_output_optimizer_active'] = 1;
    $GLOBALS['exyone_extra_api_output_optimizer_level'] = ob_get_level();
    ob_start();
}

// 结束输出缓冲并压缩输出
function exyone_extra_api_output_optimizer_end()
{
    if (empty($GLOBALS['exyone_extra_api_output_optimizer_active'])) {
        return;
    }
    $GLOBALS['exyone_extra_api_output_optimizer_active'] = 0;
    $level = isset($GLOBALS['exyone_extra_api_output_optimizer_level'])
        ? (int)$GLOBALS['exyone_extra_api_output_optimizer_level'] : 0;
    $html = '';
    while (ob_get_level() > $level) {
        $chunk = ob_get_clean();
        if ($chunk === false) {
            break;
        }
        $html = $chunk . $html;
    }
    if ($html === '') {
        return;
    }
    echo exyone_extra_api_output_optimizer_minify_html($html);
}

// API：压缩指定 HTML
function exyone_extra_api_output_optimizer_api_minify()
{
    $html = exyone_extra_api_api_param('html', '');
    if (!is_string($html)) {
        return '';
    }
    return exyone_extra_api_output_optimizer_minify_html($html);
}

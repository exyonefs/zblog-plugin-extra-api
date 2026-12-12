<?php
/**
 * 文本排版模块：Pangu 中英文混排与服务端代码高亮。
 * 由旧 exyone_extra_api/functions.php 移植，所有配置统一走 exyone_extra_api_cfg_get('text_formatter.*')。
 * 兼容 PHP 5.6，不使用空合并运算符与 PHP7 类型声明。
 */

function exyone_extra_api_text_formatter_register_assets()
{
    exyone_extra_api_assets_register('exyone-extra-api-text-formatter-css', 'css', exyone_extra_api_url('assets/exyone-extra-api.css'), 'header');
}

/* -------------------------------------------------------------------------
 * Pangu 混排
 * ------------------------------------------------------------------------- */

function exyone_extra_api_text_formatter_pangu_text($text)
{
    if ($text === null || $text === '') {
        return '';
    }
    $cjk = '\x{4E00}-\x{9FFF}\x{3400}-\x{4DBF}\x{20000}-\x{2EBEF}\x{F900}-\x{FAFF}'
        . '\x{3040}-\x{30FF}\x{31F0}-\x{31FF}\x{AC00}-\x{D7AF}\x{1100}-\x{11FF}\x{3130}-\x{318F}';
    $punct = '\x{3000}-\x{303F}\x{FF00}-\x{FF65}';

    $text = preg_replace('#([' . $cjk . '])\s+([' . $cjk . '])#u', '$1$2', $text);
    $text = preg_replace('#([' . $cjk . '])\s+([A-Za-z0-9])#u', '$1$2', $text);
    $text = preg_replace('#([A-Za-z0-9])\s+([' . $cjk . '])#u', '$1$2', $text);
    $text = preg_replace('#([' . $cjk . '])([A-Za-z0-9])#u', '$1 $2', $text);
    $text = preg_replace('#([A-Za-z0-9])([' . $cjk . '])#u', '$1 $2', $text);
    $text = preg_replace('#([' . $cjk . '])([+\-=/*])#u', '$1 $2', $text);
    $text = preg_replace('#([+\-=/*])([' . $cjk . '])#u', '$1 $2', $text);
    $text = preg_replace('#([' . $punct . '])\s+#u', '$1', $text);
    $text = preg_replace('#\s+([' . $punct . '])#u', '$1', $text);
    return $text === null ? '' : $text;
}

function exyone_extra_api_text_formatter_pangu_selector_callback($matches)
{
    return '<' . $matches[1] . (isset($matches[2]) ? $matches[2] : '') . '>'
        . exyone_extra_api_text_formatter_pangu_text($matches[3]) . '</' . $matches[1] . '>';
}

/**
 * 对 HTML 执行 Pangu 混排。
 * 可选 $selector 为逗号分隔的标签名；未指定时跳过 code/pre/script/style/textarea 内容。
 */
function exyone_extra_api_text_formatter_pangu_html($html, $selector = null)
{
    if ($html === null || $html === '') {
        return '';
    }
    if (!empty($selector)) {
        $tags = array();
        foreach (explode(',', $selector) as $tag) {
            $tag = trim($tag);
            if (preg_match('#^[a-zA-Z][a-zA-Z0-9]*$#', $tag)) {
                $tags[] = $tag;
            }
        }
        if (!empty($tags)) {
            $pattern = '#<(' . implode('|', $tags) . ')(\s[^>]*)?>(.*?)</\1>#is';
            $result = preg_replace_callback($pattern, 'exyone_extra_api_text_formatter_pangu_selector_callback', $html);
            return $result === null ? $html : $result;
        }
    }
    $parts = preg_split('#(<[^>]+>)#', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return $html;
    }
    $skip = 0;
    $out = '';
    foreach ($parts as $part) {
        if (strlen($part) > 1 && substr($part, 0, 1) === '<') {
            if (preg_match('#^<(script|style|pre|code|textarea)(\s|>)#i', $part)) {
                $skip++;
            } elseif (preg_match('#^</(script|style|pre|code|textarea)>#i', $part)) {
                $skip = max(0, $skip - 1);
            }
            $out .= $part;
        } else {
            $out .= ($skip > 0 ? $part : exyone_extra_api_text_formatter_pangu_text($part));
        }
    }
    return $out;
}

/* -------------------------------------------------------------------------
 * 代码高亮
 * ------------------------------------------------------------------------- */

function exyone_extra_api_text_formatter_keywords($lang)
{
    $common = array('true', 'false', 'null', 'undefined', 'return', 'if', 'else', 'for', 'while', 'switch', 'case', 'break', 'continue', 'function', 'class', 'new', 'this', 'var', 'let', 'const');
    $sets = array(
        'php' => array('echo', 'print', 'public', 'private', 'protected', 'static', 'function', 'class', 'interface', 'extends', 'implements', 'namespace', 'use', 'require', 'include', 'isset', 'empty', 'array', 'foreach', 'as', 'try', 'catch', 'finally', 'throw', 'global', 'define', 'include_once', 'require_once'),
        'js' => array('var', 'let', 'const', 'function', 'return', 'if', 'else', 'for', 'while', 'switch', 'case', 'break', 'continue', 'new', 'class', 'extends', 'import', 'export', 'from', 'default', 'async', 'await', 'try', 'catch', 'throw', 'typeof', 'instanceof'),
        'css' => array('important', 'inherit', 'initial', 'unset', 'media', 'supports', 'keyframes', 'import', 'charset'),
        'sql' => array('select', 'from', 'where', 'insert', 'into', 'values', 'update', 'set', 'delete', 'create', 'table', 'drop', 'alter', 'join', 'left', 'right', 'inner', 'outer', 'on', 'group', 'by', 'order', 'having', 'limit', 'distinct', 'as'),
        'py' => array('def', 'class', 'return', 'if', 'elif', 'else', 'for', 'while', 'in', 'not', 'and', 'or', 'import', 'from', 'as', 'with', 'try', 'except', 'finally', 'raise', 'lambda', 'yield', 'pass', 'self'),
        'python' => array('def', 'class', 'return', 'if', 'elif', 'else', 'for', 'while', 'in', 'not', 'and', 'or', 'import', 'from', 'as', 'with', 'try', 'except', 'finally', 'raise', 'lambda', 'yield', 'pass', 'self'),
        'java' => array('public', 'private', 'protected', 'static', 'final', 'class', 'interface', 'extends', 'implements', 'package', 'import', 'return', 'if', 'else', 'for', 'while', 'new', 'void', 'int', 'long', 'double', 'boolean', 'String', 'try', 'catch', 'throw'),
        'go' => array('package', 'import', 'func', 'return', 'if', 'else', 'for', 'range', 'var', 'const', 'type', 'struct', 'interface', 'go', 'defer', 'chan', 'map', 'nil'),
        'rust' => array('fn', 'let', 'mut', 'pub', 'struct', 'enum', 'impl', 'trait', 'use', 'mod', 'match', 'if', 'else', 'for', 'while', 'loop', 'return', 'self', 'Some', 'None'),
        'bash' => array('if', 'then', 'else', 'elif', 'fi', 'for', 'in', 'do', 'done', 'while', 'case', 'esac', 'function', 'echo', 'export', 'local', 'return'),
    );
    $lang = strtolower($lang);
    $words = isset($sets[$lang]) ? array_merge($common, $sets[$lang]) : $common;
    $words = array_unique($words);
    foreach ($words as $i => $word) {
        $words[$i] = preg_quote($word, '#');
    }
    return $words;
}

function exyone_extra_api_text_formatter_highlight_token_callback($matches)
{
    if (!empty($matches[1])) {
        return '<span class="exyone-extra-api-code-comment">' . $matches[1] . '</span>';
    }
    if (!empty($matches[2])) {
        return '<span class="exyone-extra-api-code-string">' . $matches[2] . '</span>';
    }
    if (!empty($matches[3])) {
        return '<span class="exyone-extra-api-code-number">' . $matches[3] . '</span>';
    }
    if (!empty($matches[4])) {
        return '<span class="exyone-extra-api-code-keyword">' . $matches[4] . '</span>';
    }
    return $matches[0];
}

function exyone_extra_api_text_formatter_highlight_code_callback($matches)
{
    $attrs = isset($matches[1]) ? $matches[1] : '';
    $code = isset($matches[2]) ? $matches[2] : '';
    $lang = '';
    if (preg_match('#(?:language|lang)-([a-zA-Z0-9_+\#-]+)#i', $attrs, $langMatch)) {
        $lang = strtolower($langMatch[1]);
    }
    $hashComments = in_array($lang, array('py', 'python', 'bash', 'sh', 'ruby', 'rb', 'yaml', 'yml', 'toml'), true);
    $commentPart = '(?:\/\*.*?\*\/|\/\/[^\r\n]*|--[^\r\n]*' . ($hashComments ? '|\#[^\r\n]*' : '') . ')';
    $keywordPart = implode('|', exyone_extra_api_text_formatter_keywords($lang));
    $pattern = '#(' . $commentPart . ')|("(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\')|(\b\d+(?:\.\d+)?\b)|(\b(?:' . $keywordPart . ')\b)#is';
    $highlighted = preg_replace_callback($pattern, 'exyone_extra_api_text_formatter_highlight_token_callback', $code);
    if ($highlighted === null) {
        $highlighted = $code;
    }
    return '<code' . $attrs . '>' . $highlighted . '</code>';
}

/**
 * 对 HTML 中的 <code> 块执行高亮。此函数只做转换，是否自动启用由配置在 apply_post 中判断。
 */
function exyone_extra_api_text_formatter_highlight_html($html)
{
    if ($html === null || $html === '') {
        return '';
    }
    $result = preg_replace_callback('#<code([^>]*)>(.*?)</code>#is', 'exyone_extra_api_text_formatter_highlight_code_callback', $html);
    return $result === null ? $html : $result;
}

/* -------------------------------------------------------------------------
 * 模板与 API
 * ------------------------------------------------------------------------- */

function exyone_extra_api_text_formatter_apply_post(&$template)
{
    if (!is_object($template) || !method_exists($template, 'GetTags') || !method_exists($template, 'SetTags')) {
        return;
    }
    $article = $template->GetTags('article');
    if (empty($article) || !is_object($article) || !isset($article->Content)) {
        return;
    }

    if (exyone_extra_api_cfg_get('text_formatter.pangu_enabled', 0) == 1) {
        $selector = exyone_extra_api_cfg_get('text_formatter.pangu_selector', '');
        $article->Content = exyone_extra_api_text_formatter_pangu_html(
            $article->Content,
            is_string($selector) && $selector !== '' ? $selector : null
        );
    }
    if (exyone_extra_api_cfg_get('text_formatter.highlight_enabled', 0) == 1) {
        $article->Content = exyone_extra_api_text_formatter_highlight_html($article->Content);
    }
    $template->SetTags('article', $article);
}

function exyone_extra_api_text_formatter_api_pangu()
{
    $html = exyone_extra_api_api_param('html', null);
    if ($html !== null) {
        $selector = exyone_extra_api_api_param('selector', null);
        return array('result' => exyone_extra_api_text_formatter_pangu_html(
            $html,
            is_string($selector) && $selector !== '' ? $selector : null
        ));
    }
    $text = exyone_extra_api_api_param('text', '');
    return array('result' => exyone_extra_api_text_formatter_pangu_text($text));
}

function exyone_extra_api_text_formatter_api_highlight()
{
    $html = exyone_extra_api_api_param('html', '');
    return array('result' => exyone_extra_api_text_formatter_highlight_html($html));
}

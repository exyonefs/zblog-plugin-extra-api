<?php
/**
 * 站点地图模块：从旧 mo_sitemap 移植 XML / TXT / HTML 生成算法。
 * 所有配置统一走 exyone_extra_api_cfg_get('sitemap_generator.*')，兼容 PHP 5.6。
 */

function exyone_extra_api_sitemap_generator_register_assets()
{
    // 站点地图只输出静态文件，无需向页面注册前端资源。
}

/* -------------------------------------------------------------------------
 * 基础工具
 * ------------------------------------------------------------------------- */

function exyone_extra_api_sitemap_generator_types()
{
    return array('article', 'page', 'cate', 'tag');
}

function exyone_extra_api_sitemap_generator_maxnum()
{
    $num = (int)exyone_extra_api_cfg_get('sitemap_generator.url_num', 5000);
    return $num > 0 ? $num : 5000;
}

function exyone_extra_api_sitemap_generator_maxpage()
{
    $page = (int)exyone_extra_api_cfg_get('sitemap_generator.url_page', 5);
    return $page > 0 ? $page : 5;
}

function exyone_extra_api_sitemap_generator_type_config($type)
{
    $map = array(
        'article' => array('enabled' => 'article', 'rank' => 'article_rank', 'freq' => 'article_freq', 'title' => 'Title', 'posttime' => true),
        'page'    => array('enabled' => 'page', 'rank' => 'page_rank', 'freq' => 'page_freq', 'title' => 'Title', 'posttime' => true),
        'cate'    => array('enabled' => 'cate', 'rank' => 'cate_rank', 'freq' => 'cate_freq', 'title' => 'Name', 'posttime' => false),
        'tag'     => array('enabled' => 'tag', 'rank' => 'tag_rank', 'freq' => 'tag_freq', 'title' => 'Name', 'posttime' => false),
    );
    if (!isset($map[$type])) {
        return array('enabled' => false);
    }
    $def = $map[$type];
    return array(
        'enabled'   => exyone_extra_api_cfg_get('sitemap_generator.' . $def['enabled'], 0) == 1,
        'rank'      => exyone_extra_api_cfg_get('sitemap_generator.' . $def['rank'], '0.8'),
        'freq'      => exyone_extra_api_cfg_get('sitemap_generator.' . $def['freq'], 'Daily'),
        'title'     => $def['title'],
        'posttime'  => $def['posttime'],
    );
}

function exyone_extra_api_sitemap_generator_xml_escape($value)
{
    $flags = ENT_QUOTES;
    if (defined('ENT_XML1')) {
        $flags = $flags | ENT_XML1;
    }
    return htmlspecialchars((string)$value, $flags, 'UTF-8');
}

function exyone_extra_api_sitemap_generator_host()
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp) || !isset($zbp->host)) {
        return '';
    }
    $host = rtrim((string)$zbp->host, '/');
    return $host === '' ? '' : $host . '/';
}

function exyone_extra_api_sitemap_generator_write($filename, $content)
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp) || !isset($zbp->path)) {
        return false;
    }
    $path = rtrim($zbp->path, '/\\') . '/' . ltrim($filename, '/');
    $result = @file_put_contents($path, $content);
    return $result !== false;
}

function exyone_extra_api_sitemap_generator_items($type, $offset, $limit)
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp)) {
        return array();
    }
    $limit = array((int)$offset, (int)$limit);
    if ($type === 'article' || $type === 'page') {
        if (!method_exists($zbp, 'GetPostList')) {
            return array();
        }
        $where = array(
            array('=', 'log_Status', 0),
            array('=', 'log_Type', $type === 'article' ? 0 : 1),
        );
        $order = array('log_PostTime' => 'DESC');
        $items = $zbp->GetPostList('*', $where, $order, $limit);
    } elseif ($type === 'cate') {
        if (!method_exists($zbp, 'GetCategoryList')) {
            return array();
        }
        $items = $zbp->GetCategoryList('*', array(), array(), $limit);
    } elseif ($type === 'tag') {
        if (!method_exists($zbp, 'GetTagList')) {
            return array();
        }
        $items = $zbp->GetTagList('*', array(), array(), $limit);
    } else {
        return array();
    }
    return is_array($items) ? $items : array();
}

function exyone_extra_api_sitemap_generator_field($item, $field, $default = '')
{
    if (is_object($item) && isset($item->$field)) {
        return $item->$field;
    }
    if (is_array($item) && isset($item[$field])) {
        return $item[$field];
    }
    return $default;
}

/* -------------------------------------------------------------------------
 * XML / TXT / HTML 生成
 * ------------------------------------------------------------------------- */

function exyone_extra_api_sitemap_generator_xml($items, $conf)
{
    global $zbp;
    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="utf-8"?><urlset />');

    $home = $xml->addChild('url');
    $home->addChild('loc', exyone_extra_api_sitemap_generator_xml_escape(exyone_extra_api_sitemap_generator_host()));
    $home->addChild('lastmod', date('Y-m-d'));
    $home->addChild('changefreq', 'Daily');
    $home->addChild('priority', '1.0');

    foreach ($items as $item) {
        $url = $xml->addChild('url');
        $url->addChild('loc', exyone_extra_api_sitemap_generator_xml_escape(exyone_extra_api_sitemap_generator_field($item, 'Url')));
        if (!empty($conf['posttime'])) {
            $posttime = (int)exyone_extra_api_sitemap_generator_field($item, 'PostTime', time());
            $lastmod = date('Y-m-d', $posttime > 0 ? $posttime : time());
        } else {
            $lastmod = date('Y-m-d');
        }
        $url->addChild('lastmod', $lastmod);
        $url->addChild('changefreq', exyone_extra_api_sitemap_generator_xml_escape($conf['freq']));
        $url->addChild('priority', exyone_extra_api_sitemap_generator_xml_escape($conf['rank']));
    }
    return $xml->asXML();
}

function exyone_extra_api_sitemap_generator_txt($items)
{
    $text = exyone_extra_api_sitemap_generator_host() . "\r\n";
    foreach ($items as $item) {
        $text .= exyone_extra_api_sitemap_generator_field($item, 'Url') . "\r\n";
    }
    return $text;
}

function exyone_extra_api_sitemap_generator_html($items, $conf)
{
    global $zbp;
    $templateFile = dirname(__FILE__) . '/assets/sitemap.dat';
    $html = is_readable($templateFile) ? @file_get_contents($templateFile) : '';
    if ($html === false || $html === '') {
        return '';
    }
    $rows = '';
    foreach ($items as $item) {
        $title = exyone_extra_api_sitemap_generator_field($item, $conf['title']);
        $url = exyone_extra_api_sitemap_generator_field($item, 'Url');
        $rows .= '<tr><td><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</a></td></tr>' . "\r\n";
    }
    $name = isset($zbp) && is_object($zbp) && isset($zbp->name) ? $zbp->name : '';
    $html = str_replace('{网站名称}', htmlspecialchars($name, ENT_QUOTES, 'UTF-8'), $html);
    $html = str_replace('{host}', htmlspecialchars(exyone_extra_api_sitemap_generator_host(), ENT_QUOTES, 'UTF-8'), $html);
    $html = str_replace('{time}', date('Y-m-d H:i:s'), $html);
    $html = str_replace('{content}', $rows, $html);
    return $html;
}

function exyone_extra_api_sitemap_generator_index_entry($filename)
{
    $line = "\t\t<sitemap>\r\n";
    $line .= "\t\t\t<loc>" . exyone_extra_api_sitemap_generator_xml_escape(exyone_extra_api_sitemap_generator_host() . $filename) . "</loc>\r\n";
    $line .= "\t\t\t<lastmod>" . date('Y-m-d') . "</lastmod>\r\n";
    $line .= "\t\t</sitemap>\r\n";
    return $line;
}

function exyone_extra_api_sitemap_generator_content($format, $items, $conf)
{
    if ($format === 'xml') {
        return exyone_extra_api_sitemap_generator_xml($items, $conf);
    }
    if ($format === 'txt') {
        return exyone_extra_api_sitemap_generator_txt($items);
    }
    if ($format === 'html') {
        return exyone_extra_api_sitemap_generator_html($items, $conf);
    }
    return '';
}

/**
 * 生成 sitemap_article_*.xml/txt/html、sitemap_page_*、sitemap_cate_*、
 * sitemap_tag_* 以及 sitemaps.xml，返回实际写入的文件名列表。
 */
function exyone_extra_api_sitemap_generator_generate()
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp)) {
        return array();
    }

    $formats = array(
        'xml'  => exyone_extra_api_cfg_get('sitemap_generator.xml', 1) == 1,
        'txt'  => exyone_extra_api_cfg_get('sitemap_generator.txt', 0) == 1,
        'html' => exyone_extra_api_cfg_get('sitemap_generator.html', 0) == 1,
    );
    $maxnum = exyone_extra_api_sitemap_generator_maxnum();
    $maxpage = exyone_extra_api_sitemap_generator_maxpage();
    $files = array();
    $index = '';

    foreach (exyone_extra_api_sitemap_generator_types() as $type) {
        $conf = exyone_extra_api_sitemap_generator_type_config($type);
        if (empty($conf['enabled'])) {
            continue;
        }
        for ($i = 0; $i < $maxpage; $i++) {
            $items = exyone_extra_api_sitemap_generator_items($type, $maxnum * $i, $maxnum);
            $count = count($items);
            if ($count === 0) {
                break;
            }
            foreach ($formats as $format => $enabled) {
                if (!$enabled) {
                    continue;
                }
                $filename = 'sitemap_' . $type . '_' . ($i + 1) . '.' . $format;
                $content = exyone_extra_api_sitemap_generator_content($format, $items, $conf);
                if ($content !== '' && exyone_extra_api_sitemap_generator_write($filename, $content)) {
                    $files[] = $filename;
                    if ($format === 'xml') {
                        $index .= exyone_extra_api_sitemap_generator_index_entry($filename);
                    }
                }
            }
            if ($count < $maxnum) {
                break;
            }
        }
    }

    $indexXml = '<?xml version="1.0" encoding="UTF-8"?>' . "\r\n"
        . "\t<sitemapindex>\r\n" . $index . "\t</sitemapindex>\r\n";
    if (exyone_extra_api_sitemap_generator_write('sitemaps.xml', $indexXml)) {
        $files[] = 'sitemaps.xml';
    }
    return $files;
}

/* -------------------------------------------------------------------------
 * API 与后台动作
 * ------------------------------------------------------------------------- */

function exyone_extra_api_sitemap_generator_api_generate()
{
    $files = exyone_extra_api_sitemap_generator_generate();
    return array(
        'ok'    => true,
        'count' => count($files),
        'files' => $files,
    );
}

function exyone_extra_api_sitemap_generator_settings_actions()
{
    return array('generate' => '生成站点地图');
}

function exyone_extra_api_sitemap_generator_action_generate()
{
    $files = exyone_extra_api_sitemap_generator_generate();
    if (function_exists('exyone_extra_api_admin_hint')) {
        exyone_extra_api_admin_hint('已生成 ' . count($files) . ' 个站点地图文件');
    }
    return $files;
}

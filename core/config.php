<?php
/**
 * Extra API 统一配置层
 * 所有模块共用 Config('exyone_extra_api')，键名使用 "模块.字段" 形式。
 */

function exyone_extra_api_cfg_sections()
{
    return array(
        'system' => array(
            'label' => '系统',
            'desc' => '内核状态与迁移标记',
            'fields' => array(
                array('key' => 'migration_version', 'label' => '配置迁移版本', 'type' => 'number', 'default' => 0, 'readonly' => true),
            ),
        ),
        'content_insights' => array(
            'label' => '内容洞察',
            'desc' => '文章/全站字数统计、模板标签与缓存',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用内容洞察', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'cache_ttl', 'label' => '全站字数缓存秒数', 'type' => 'number', 'default' => 3600),
                array('key' => 'show_total_tag', 'label' => '输出全站字数模板标签', 'type' => 'checkbox', 'default' => 1),
            ),
        ),
        'text_formatter' => array(
            'label' => '文本排版',
            'desc' => 'Pangu 中英文混排与服务端代码高亮',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用文本排版', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'pangu_enabled', 'label' => '自动 Pangu 混排', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'highlight_enabled', 'label' => '自动代码高亮', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'highlight_theme', 'label' => '高亮主题', 'type' => 'select', 'default' => 'light', 'options' => array('light' => '浅色', 'dark' => '深色')),
            ),
        ),
        'output_optimizer' => array(
            'label' => '输出优化',
            'desc' => '全站唯一 HTML 压缩管线，合并原 HTML_Compression 与 extra-api 压缩',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用输出优化', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'minify_enabled', 'label' => '启用 HTML 压缩', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'keyword_replace', 'label' => '关键词替换（每行 原词===新词）', 'type' => 'textarea', 'default' => ''),
                array('key' => 'minify_css', 'label' => '压缩内联 CSS', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'minify_js', 'label' => '压缩内联 JS', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'skip_feed', 'label' => '跳过 Feed 页面', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'exclude_paths', 'label' => '排除路径（每行一个，匹配 REQUEST_URI）', 'type' => 'textarea', 'default' => "/zb_system/\r\n/zb_users/admin/\r\n/zb_users/plugin/\r\n/ajax.php"),
            ),
        ),
        'feed_center' => array(
            'label' => 'Feed 中心',
            'desc' => '评论 RSS 与 Feed XSL 美化统一管线',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用 Feed 中心', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'comment_rss_enabled', 'label' => '启用评论 RSS', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'feed_style', 'label' => 'Feed 美化样式', 'type' => 'select', 'default' => 'beauty', 'options' => array('beauty' => 'beauty', 'minimal' => 'minimal', 'custom' => '自定义')),
                array('key' => 'custom_css', 'label' => '自定义 CSS（选择“自定义”样式时生效，注入内置 XSL 模板）', 'type' => 'textarea', 'default' => ''),
                array('key' => 'custom_xsl', 'label' => '自定义 XSL（可选；填写后优先于自定义 CSS，作为完整样式文件使用）', 'type' => 'textarea', 'default' => ''),
                array('key' => 'token_expire', 'label' => '评论 Feed 令牌有效期（秒）', 'type' => 'number', 'default' => 11822400),
                array('key' => 'claim_delay', 'label' => '网址认领生效延时（秒）', 'type' => 'number', 'default' => 86400),
                array('key' => 'old_comment_window', 'label' => '新评论判定窗口（秒）', 'type' => 'number', 'default' => 767),
                array('key' => 'max_comment_age', 'label' => '认领最大无评论时间（秒）', 'type' => 'number', 'default' => 5097600),
                array('key' => 'allowlist', 'label' => '评论网址白名单', 'type' => 'textarea', 'default' => ''),
            ),
        ),
        'sitemap_generator' => array(
            'label' => '站点地图',
            'desc' => '生成 XML/TXT/HTML 站点地图索引',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用站点地图', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'xml', 'label' => '生成 XML', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'txt', 'label' => '生成 TXT', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'html', 'label' => '生成 HTML', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'article', 'label' => '包含文章', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'article_rank', 'label' => '文章权重', 'type' => 'text', 'default' => '0.8'),
                array('key' => 'article_freq', 'label' => '文章更新频率', 'type' => 'text', 'default' => 'Daily'),
                array('key' => 'page', 'label' => '包含页面', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'page_rank', 'label' => '页面权重', 'type' => 'text', 'default' => '0.8'),
                array('key' => 'page_freq', 'label' => '页面更新频率', 'type' => 'text', 'default' => 'Daily'),
                array('key' => 'cate', 'label' => '包含分类', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'cate_rank', 'label' => '分类权重', 'type' => 'text', 'default' => '0.6'),
                array('key' => 'cate_freq', 'label' => '分类更新频率', 'type' => 'text', 'default' => 'Daily'),
                array('key' => 'tag', 'label' => '包含标签', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'tag_rank', 'label' => '标签权重', 'type' => 'text', 'default' => '0.6'),
                array('key' => 'tag_freq', 'label' => '标签更新频率', 'type' => 'text', 'default' => 'weekly'),
                array('key' => 'url_num', 'label' => '每文件 URL 数', 'type' => 'number', 'default' => 5000),
                array('key' => 'url_page', 'label' => '索引展示分页', 'type' => 'number', 'default' => 5),
            ),
        ),
        'image_thumbnails' => array(
            'label' => '图片缩略图',
            'desc' => '缩略图生成、缓存与防盗链',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用图片缩略图', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'version', 'label' => '缓存版本', 'type' => 'text', 'default' => '1.0'),
                array('key' => 'checkhost', 'label' => '校验来源主机', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'on', 'label' => '启用缩略图输出', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'otherurl', 'label' => '远程图片代理地址', 'type' => 'text', 'default' => ''),
                array('key' => 'changeurl', 'label' => '替换图片地址', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'aucode', 'label' => '授权码', 'type' => 'text', 'default' => ''),
            ),
        ),
        'media_lightbox' => array(
            'label' => '媒体灯箱',
            'desc' => '正文图片 fancyBox 灯箱',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用媒体灯箱', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'gallery', 'label' => '图库分组名', 'type' => 'text', 'default' => 'images'),
                array('key' => 'selector', 'label' => '图片选择器', 'type' => 'text', 'default' => 'img'),
            ),
        ),
        'site_identity' => array(
            'label' => '站点身份',
            'desc' => '站点图标与会员头像统一展示',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用站点身份', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'favicon_enabled', 'label' => '启用站点 favicon', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'favicon_code', 'label' => 'favicon head 代码', 'type' => 'textarea', 'default' => '<link rel="shortcut icon" href="{$host}zb_users/plugin/exyone_extra_api/vendor/site_identity/favicon.ico" type="image/x-icon">'),
                array('key' => 'apple_enabled', 'label' => '启用苹果触摸图标', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'apple_code', 'label' => '苹果图标 head 代码', 'type' => 'textarea', 'default' => '<link rel="apple-touch-icon" href="{$host}zb_users/plugin/exyone_extra_api/vendor/site_identity/apple.png">'),
                array('key' => 'avatar_enabled', 'label' => '启用会员头像', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'avatar_prefer_upload', 'label' => '优先使用本地上传头像', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'avatar_default', 'label' => '默认头像样式', 'type' => 'text', 'default' => 'letter1'),
                array('key' => 'avatar_size', 'label' => '头像尺寸', 'type' => 'number', 'default' => 60),
            ),
        ),
        'editor_assistant' => array(
            'label' => '编辑助手',
            'desc' => '文章编辑页自动别名与布局调整',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用编辑助手', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'auto_alias', 'label' => '自动生成别名', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'alias_format', 'label' => '别名格式（可组合多个占位符）', 'type' => 'text', 'default' => '{Y}{m}{d}{timestamp}'),
                array('key' => 'random_length', 'label' => '随机字符串长度（1-128，{str-random} 使用）', 'type' => 'number', 'default' => 12),
                array(
                    'key'      => 'alias_tokens',
                    'label'    => '可用占位符',
                    'type'     => 'table',
                    'readonly' => true,
                    'default'  => '',
                    'rows'     => array(
                        array('{Y}', '四位年份，如 2022'),
                        array('{y}', '两位年份，如 22'),
                        array('{m}', '两位月份，如 01'),
                        array('{d}', '两位日期，如 04'),
                        array('{timestamp}', '秒级时间戳'),
                        array('{uniqid}', '唯一字符串'),
                        array('{str-random}', '随机字符串，长度取上方设置'),
                        array('{str-random-N}', 'N 位随机字符串，如 {str-random-8}'),
                        array('{uid}', '用户 ID，游客为 0'),
                    ),
                ),
                array('key' => 'reorder_editor', 'label' => '调整编辑器布局', 'type' => 'checkbox', 'default' => 1),
            ),
        ),
        'id_recycler' => array(
            'label' => 'ID 回收',
            'desc' => '新建内容时复用数据库空缺 ID',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用 ID 回收', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'post', 'label' => '文章', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'category', 'label' => '分类', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'tag', 'label' => '标签', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'comment', 'label' => '评论', 'type' => 'checkbox', 'default' => 0),
                array('key' => 'member', 'label' => '用户', 'type' => 'checkbox', 'default' => 0),
            ),
        ),
        'database_console' => array(
            'label' => '数据库控制台',
            'desc' => 'Adminer 数据库管理',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用数据库控制台', 'type' => 'checkbox', 'default' => 1),
            ),
        ),
        'file_explorer' => array(
            'label' => '文件管理器',
            'desc' => 'Tiny File Manager 在线文件管理',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用文件管理器', 'type' => 'checkbox', 'default' => 1),
            ),
        ),
        'api_gateway' => array(
            'label' => 'API 网关',
            'desc' => '统一 HTTP API 与鉴权',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用 API 网关', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'token', 'label' => '访问令牌（留空禁用）', 'type' => 'text', 'default' => ''),
            ),
        ),
    );
}

function exyone_extra_api_cfg_defaults()
{
    $defaults = array();
    foreach (exyone_extra_api_cfg_sections() as $section => $def) {
        foreach ($def['fields'] as $field) {
            $defaults[$section . '.' . $field['key']] = $field['default'];
        }
    }
    return $defaults;
}

/**
 * Z-Blog 的 Config::__set() 会先用 FilterCorrectName() 清洗键名，
 * 该函数会删除 "." 等字符；而 __get() / __isset() 不清洗。
 * 因此带 "." 的逻辑键必须先映射成只含 [0-9A-Za-z_-] 的存储键，
 * 否则写入与读取的键名不一致，保存后仍会读到默认值。
 */
function exyone_extra_api_cfg_storage_key($key)
{
    return preg_replace('/[^0-9A-Za-z_-]/', '_', (string)$key);
}

function exyone_extra_api_cfg_get($key, $default = null)
{
    global $zbp;
    $logicalKey = (string)$key;
    $defaults = exyone_extra_api_cfg_defaults();
    if ($default === null && array_key_exists($logicalKey, $defaults)) {
        $default = $defaults[$logicalKey];
    }
    if (!isset($zbp) || !is_object($zbp)) {
        return $default;
    }
    $key = exyone_extra_api_cfg_storage_key($logicalKey);
    $name = 'exyone_extra_api';
    if (method_exists($zbp, 'HasConfig') && !$zbp->HasConfig($name)) {
        return $default;
    }
    $cfg = $zbp->Config($name);
    if (isset($cfg->{$key})) {
        return $cfg->{$key};
    }
    /* 兼容旧版本写入的键名：FilterCorrectName 会把 "." 直接删掉 */
    $legacyKey = str_replace('.', '', $logicalKey);
    if ($legacyKey !== $key && isset($cfg->{$legacyKey})) {
        return $cfg->{$legacyKey};
    }
    return $default;
}

function exyone_extra_api_cfg_set($key, $value)
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp)) {
        return;
    }
    $cfg = $zbp->Config('exyone_extra_api');
    $cfg->{exyone_extra_api_cfg_storage_key($key)} = $value;
}

function exyone_extra_api_cfg_save()
{
    global $zbp;
    if (isset($zbp) && is_object($zbp)) {
        $zbp->SaveConfig('exyone_extra_api');
    }
}

function exyone_extra_api_cfg_module_enabled($module)
{
    return exyone_extra_api_cfg_get($module . '.enabled', 1) == 1;
}

function exyone_extra_api_cfg_bool($value)
{
    return ($value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on') ? '1' : '0';
}

function exyone_extra_api_cfg_legacy_map()
{
    return array(
        'HTML_Compression' => array(
            'keyword_replace' => 'output_optimizer.keyword_replace',
        ),
        'cmt2rss' => array(
            'allowlist' => 'feed_center.allowlist',
        ),
        'mz_PrettyFeed' => array(
            'style' => 'feed_center.feed_style',
        ),
        'mo_sitemap' => array(
            'SitemapXml' => 'sitemap_generator.xml',
            'SitemapArticle' => 'sitemap_generator.article',
            'SitemapArticleRank' => 'sitemap_generator.article_rank',
            'SitemapArticleFreq' => 'sitemap_generator.article_freq',
            'SitemapPage' => 'sitemap_generator.page',
            'SitemapPageRank' => 'sitemap_generator.page_rank',
            'SitemapPageFreq' => 'sitemap_generator.page_freq',
            'SitemapCate' => 'sitemap_generator.cate',
            'SitemapCateRank' => 'sitemap_generator.cate_rank',
            'SitemapCateFreq' => 'sitemap_generator.cate_freq',
            'SitemapTag' => 'sitemap_generator.tag',
            'SitemapTagRank' => 'sitemap_generator.tag_rank',
            'SitemapTagFreq' => 'sitemap_generator.tag_freq',
            'UrlNum' => 'sitemap_generator.url_num',
            'UrlPage' => 'sitemap_generator.url_page',
        ),
        'sf_img1' => array(
            'version' => 'image_thumbnails.version',
            'checkhost' => 'image_thumbnails.checkhost',
            'on' => 'image_thumbnails.on',
            'otherurl' => 'image_thumbnails.otherurl',
            'changeurl' => 'image_thumbnails.changeurl',
            'aucode' => 'image_thumbnails.aucode',
        ),
        'usebreakid' => array(
            'post' => 'id_recycler.post',
            'category' => 'id_recycler.category',
            'tag' => 'id_recycler.tag',
            'comment' => 'id_recycler.comment',
            'member' => 'id_recycler.member',
        ),
        'WeAvatar' => array(
            'perfer_upload' => 'site_identity.avatar_prefer_upload',
            'default_avatar' => 'site_identity.avatar_default',
            'avatar_size' => 'site_identity.avatar_size',
        ),
        'erx_Favicon' => array(
            'favicon' => 'site_identity.favicon_enabled',
            'favcode' => 'site_identity.favicon_code',
            'apple' => 'site_identity.apple_enabled',
            'appcode' => 'site_identity.apple_code',
        ),
    );
}

function exyone_extra_api_cfg_migrate_legacy()
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp)) {
        return;
    }
    if (exyone_extra_api_cfg_get('system.migration_version', 0) >= 1) {
        return;
    }
    $defaults = exyone_extra_api_cfg_defaults();
    foreach (exyone_extra_api_cfg_legacy_map() as $oldSection => $map) {
        if (!method_exists($zbp, 'HasConfig') || !$zbp->HasConfig($oldSection)) {
            continue;
        }
        $old = $zbp->Config($oldSection);
        foreach ($map as $oldKey => $newKey) {
            if ($newKey === '' || !isset($old->$oldKey)) {
                continue;
            }
            $value = $old->$oldKey;
            if ($value === '' || $value === null) {
                continue;
            }
            if (isset($defaults[$newKey]) && is_numeric($defaults[$newKey]) && !is_numeric($value)) {
                $value = exyone_extra_api_cfg_bool($value);
            }
            exyone_extra_api_cfg_set($newKey, $value);
        }
        if (method_exists($zbp, 'DelConfig')) {
            $zbp->DelConfig($oldSection);
        }
    }
    exyone_extra_api_cfg_set('system.migration_version', 1);
    exyone_extra_api_cfg_save();
}

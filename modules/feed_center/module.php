<?php
/**
 * Feed 中心模块：统一 Feed XSL 美化与评论 RSS 管线。
 * 兼容 PHP 5.6，所有函数均以 exyone_extra_api_feed_center_ 开头。
 */

// 注册前台与后台脚本
function exyone_extra_api_feed_center_register_assets()
{
    exyone_extra_api_assets_register(
        'exyone-extra-api-feed-center-js',
        'js',
        exyone_extra_api_module_url('feed_center', 'assets/script.js'),
        'footer'
    );
    exyone_extra_api_assets_register(
        'exyone-extra-api-feed-center-admin-js',
        'js',
        exyone_extra_api_module_url('feed_center', 'assets/admin.js'),
        'admin_footer'
    );
}

// 模块内部状态，保证输出只发生一次
function exyone_extra_api_feed_center_state()
{
    if (!isset($GLOBALS['exyone_extra_api_feed_center_state'])
        || !is_array($GLOBALS['exyone_extra_api_feed_center_state'])) {
        $GLOBALS['exyone_extra_api_feed_center_state'] = array(
            'active' => 0,
            'done' => 0,
            'comment' => 0,
            'level' => 0,
        );
    }
    return $GLOBALS['exyone_extra_api_feed_center_state'];
}

// 读取 GET 参数，兼容未加载 Z-Blog 函数的环境
function exyone_extra_api_feed_center_get($key)
{
    if (function_exists('GetVars')) {
        return GetVars($key, 'GET');
    }
    return isset($_GET[$key]) ? $_GET[$key] : null;
}

// 由 var-xsl 生成内联 CSS 的 bin-xsl 文件
function exyone_extra_api_feed_center_build_xsl()
{
    $source = exyone_extra_api_path('modules/feed_center/assets/var-xsl/');
    $target = exyone_extra_api_path('modules/feed_center/assets/bin-xsl/');
    if (!is_dir($target)) {
        @mkdir($target, 0755, true);
    }
    foreach (array('beauty', 'minimal') as $style) {
        $xsl = @file_get_contents($source . $style . '.xsl');
        $css = @file_get_contents($source . $style . '.css');
        if ($xsl === false || $css === false) {
            continue;
        }
        $url = exyone_extra_api_url('modules/feed_center/assets/bin-xsl/' . $style . '.xsl');
        $output = str_replace('/* MZ_PRETTYFEED_CSS */', $css, $xsl);
        $output = str_replace('__EXYONE_EXTRA_API_FEED_XSL_URL__', $url, $output);
        @file_put_contents($target . $style . '.xsl', $output);
    }

    // 自定义样式：完整 XSL 优先，否则把自定义 CSS 注入内置 beauty 模板。
    $customXsl = (string)exyone_extra_api_cfg_get('feed_center.custom_xsl', '');
    $customUrl = exyone_extra_api_url('modules/feed_center/assets/bin-xsl/custom.xsl');
    $customOutput = '';
    if ($customXsl !== '') {
        $customOutput = str_replace('__EXYONE_EXTRA_API_FEED_XSL_URL__', $customUrl, $customXsl);
    } else {
        $baseXsl = @file_get_contents($source . 'beauty.xsl');
        if ($baseXsl !== false) {
            $customCss = (string)exyone_extra_api_cfg_get('feed_center.custom_css', '');
            $customOutput = str_replace('/* MZ_PRETTYFEED_CSS */', $customCss, $baseXsl);
            $customOutput = str_replace('__EXYONE_EXTRA_API_FEED_XSL_URL__', $customUrl, $customOutput);
        }
    }
    if ($customOutput !== '') {
        @file_put_contents($target . 'custom.xsl', $customOutput);
    } elseif (!file_exists($target . 'custom.xsl') && file_exists($target . 'beauty.xsl')) {
        @copy($target . 'beauty.xsl', $target . 'custom.xsl');
    }
}

// 设置保存后重建自定义样式
function exyone_extra_api_feed_center_on_settings_saved()
{
    exyone_extra_api_feed_center_build_xsl();
}

// 设置页动作：重建 XSL 样式
function exyone_extra_api_feed_center_settings_actions()
{
    return array('build_xsl' => '重建 XSL 样式');
}

function exyone_extra_api_feed_center_action_build_xsl()
{
    exyone_extra_api_feed_center_build_xsl();
    exyone_extra_api_admin_hint('XSL 样式已重建');
}

// API：返回当前样式与样式地址
function exyone_extra_api_feed_center_api_style()
{
    $style = (string)exyone_extra_api_cfg_get('feed_center.feed_style', 'beauty');
    if (!in_array($style, array('beauty', 'minimal', 'custom'), true)) {
        $style = 'beauty';
    }
    return array(
        'style' => $style,
        'url' => exyone_extra_api_url('modules/feed_center/assets/bin-xsl/' . $style . '.xsl'),
    );
}

// 普通 Feed：在 XML 声明后注入 xml-stylesheet
function exyone_extra_api_feed_center_inject_stylesheet($content)
{
    if (!is_string($content) || $content === '') {
        return $content;
    }
    $style = exyone_extra_api_cfg_get('feed_center.feed_style', 'beauty');
    if (!in_array($style, array('beauty', 'minimal', 'custom'), true)) {
        $style = 'beauty';
    }
    $url = exyone_extra_api_url('modules/feed_center/assets/bin-xsl/' . $style . '.xsl');
    $instruction = '<?xml-stylesheet type="text/xsl" href="'
        . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"?>';
    $result = preg_replace_callback(
        '/^(<\?xml[^?]*\?>)/',
        function ($matches) use ($instruction) {
            return $matches[1] . $instruction;
        },
        $content,
        1
    );
    return $result === null ? $content : $result;
}

// 取出本次 Feed 管线的全部缓冲内容
function exyone_extra_api_feed_center_take_buffer($state)
{
    $level = isset($state['level']) ? (int)$state['level'] : 0;
    $html = '';
    while (ob_get_level() > $level) {
        $chunk = ob_get_clean();
        if ($chunk === false) {
            break;
        }
        $html = $chunk . $html;
    }
    return $html;
}

// 开始统一 Feed 管线
function exyone_extra_api_feed_center_begin()
{
    if (!exyone_extra_api_cfg_module_enabled('feed_center')) {
        return;
    }
    $state = exyone_extra_api_feed_center_state();
    if (!empty($state['active'])) {
        return;
    }
    $cmt = exyone_extra_api_feed_center_get('cmt2rss');
    $commentMode = ($cmt !== null && exyone_extra_api_cfg_get('feed_center.comment_rss_enabled', 1) == 1);
    $GLOBALS['exyone_extra_api_feed_center_state'] = array(
        'active' => 1,
        'done' => 0,
        'comment' => $commentMode ? 1 : 0,
        'level' => ob_get_level(),
    );
    ob_start();
}

// 结束统一 Feed 管线：普通 Feed 注入样式，评论 Feed 自行输出
function exyone_extra_api_feed_center_end(&$rss2 = null)
{
    $state = exyone_extra_api_feed_center_state();
    if (empty($state['active']) || !empty($state['done'])) {
        return;
    }
    $GLOBALS['exyone_extra_api_feed_center_state']['active'] = 0;
    $GLOBALS['exyone_extra_api_feed_center_state']['done'] = 1;
    $buffer = exyone_extra_api_feed_center_take_buffer($state);

    if (!empty($state['comment'])) {
        $url = exyone_extra_api_feed_center_get('cmtURL');
        if ($url !== null && $url !== '') {
            $xml = exyone_extra_api_feed_center_claim_xml($url, $rss2);
        } else {
            $xml = exyone_extra_api_feed_center_comment_xml();
        }
        if (!headers_sent()) {
            header('Content-Type: text/xml; charset=utf-8');
        }
        echo $xml === '' ? $buffer : $xml;
        return;
    }
    echo exyone_extra_api_feed_center_inject_stylesheet($buffer);
}

// 创建 Rss2 对象
function exyone_extra_api_feed_center_new_rss($title)
{
    global $zbp;
    if (!class_exists('Rss2')) {
        return null;
    }
    $name = isset($zbp->name) ? $zbp->name : '';
    $host = isset($zbp->host) ? $zbp->host : '';
    $subname = isset($zbp->subname) ? $zbp->subname : '';
    return new Rss2($title . $name, $host, $subname);
}

// 最近评论列表
function exyone_extra_api_feed_center_recent_comments()
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp) || !method_exists($zbp, 'GetCommentList')) {
        return array();
    }
    $count = isset($zbp->option['ZC_RSS2_COUNT']) ? (int)$zbp->option['ZC_RSS2_COUNT'] : 10;
    if ($count <= 0) {
        $count = 10;
    }
    $comments = $zbp->GetCommentList('*', null, array('comm_PostTime' => 'DESC'), $count * 2, null);
    return is_array($comments) ? $comments : array();
}

// 拼接评论锚点地址
function exyone_extra_api_feed_center_url_hash($url, $cmtID)
{
    $url = (string)$url;
    $glue = (strpos($url, '?') !== false) ? '&cmt=' : '?cmt=';
    return $url . $glue . $cmtID . '#cmt' . $cmtID;
}

// 生成 RSS 内容中的链接
function exyone_extra_api_feed_center_a($href, $title, $text = '')
{
    if ($text === '') {
        $text = $href;
    }
    return '<a target="_blank" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8')
        . '" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">'
        . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</a>';
}

// 按白名单屏蔽评论中的网址
function exyone_extra_api_feed_center_kill_url($content, $allowlist = null)
{
    if (!is_string($content) || $content === '') {
        return $content;
    }
    if ($allowlist === null) {
        $allowlist = exyone_extra_api_cfg_get('feed_center.allowlist', '');
    }
    $pattern = '/(?<host>(?:[a-zA-Z0-9-]+\.)*[a-zA-Z0-9-]+\.[a-zA-Z0-9-]+)/';
    if (!preg_match_all($pattern, $content, $matches)) {
        return $content;
    }
    foreach ($matches['host'] as $value) {
        $allowed = function_exists('HasNameInString')
            ? HasNameInString($allowlist, $value)
            : strpos((string)$allowlist, $value) !== false;
        if ($allowed) {
            continue;
        }
        $content = str_replace($value, '***', $content);
    }
    return $content;
}

// 生成带令牌的评论 Feed 地址
function exyone_extra_api_feed_center_feed_url()
{
    global $zbp;
    $expire = (int)exyone_extra_api_cfg_get('feed_center.token_expire', 11822400);
    $stamp = time() + $expire;
    $token = function_exists('CreateWebToken') ? CreateWebToken('cmt2rss', $stamp) : '';
    $host = isset($zbp->host) ? rtrim($zbp->host, '/') : '';
    return $host . '/feed.php?cmt2rss=' . $stamp . '&token=' . rawurlencode($token);
}

// 评论 RSS：令牌校验、评论列表、待审核与管理链接
function exyone_extra_api_feed_center_comment_xml()
{
    global $zbp;
    $rss2 = exyone_extra_api_feed_center_new_rss('[评论输出]');
    if ($rss2 === null) {
        return '';
    }
    $time = time();
    $token = exyone_extra_api_feed_center_get('token');
    $valid = function_exists('VerifyWebToken') ? VerifyWebToken($token, 'cmt2rss') : false;
    if (!$valid) {
        $date = date('Ymd');
        $title = "Token失效，请重新获取[{$date}]";
        $link = exyone_extra_api_settings_url('feed_center');
        $rss2->addItem($title, $link . '&date=' . $date, "<p>{$title}</p>", $time);
        return $rss2->saveXML();
    }

    $comments = exyone_extra_api_feed_center_recent_comments();
    $host = isset($zbp->host) ? rtrim($zbp->host, '/') : '';
    foreach ($comments as $comment) {
        $name = isset($comment->Name) ? $comment->Name : '';
        $post = isset($comment->Post) ? $comment->Post : null;
        $postTitle = is_object($post) && isset($post->Title) ? $post->Title : '';
        $postUrl = is_object($post) && isset($post->Url) ? $post->Url : $host;
        $title = "「{$name}」评论了《{$postTitle}》";
        $url = exyone_extra_api_feed_center_url_hash($postUrl, $comment->ID);
        if (!empty($comment->IsChecking)) {
            $title = "[待审核]{$name}评论了《{$postTitle}》";
            $url = $host . '/zb_system/admin/index.php?act=CommentMng&ischecking=1';
        }
        $author = isset($comment->Author) ? $comment->Author : null;
        $homePage = is_object($author) && isset($author->HomePage) ? $author->HomePage : '';
        $email = is_object($author) && isset($author->Email) ? $author->Email : '';
        $content = "ID：{$comment->ID}<br>\n";
        $content .= "用户：{$name}<br>\n";
        $content .= '主页：' . exyone_extra_api_feed_center_a($homePage, $name) . "<br>\n";
        $content .= "邮箱：{$email}<br>\n";
        $content .= '时间：' . date('Y-m-d H:i:s', $comment->PostTime) . "<br>\n";
        $rawContent = isset($comment->Content) ? $comment->Content : '';
        $safeContent = exyone_extra_api_feed_center_kill_url($rawContent);
        $content .= "<b>{$name}</b>：{$safeContent}<br>\n";
        $content .= '<a title="查看" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
            . '">[查看]</a>';
        $manage = exyone_extra_api_settings_url('feed_center')
            . '&act=update&read_getWord=' . urlencode($name);
        $content .= exyone_extra_api_feed_center_a($manage, '管理', '[管理]');
        $search = $host . '/zb_system/admin/index.php?act=CommentMng#' . urlencode($name);
        $content .= exyone_extra_api_feed_center_a($search, '搜索', '[搜索]');
        $rss2->addItem($title, $url, $content, $comment->PostTime);
    }
    return $rss2->saveXML();
}

// 网址认领与解除屏蔽流程
function exyone_extra_api_feed_center_claim_xml($url, $rss2 = null)
{
    global $zbp;
    if (!is_object($rss2) || !method_exists($rss2, 'addItem')
        || !method_exists($rss2, 'saveXML')) {
        $rss2 = exyone_extra_api_feed_center_new_rss('[评论网址认领]');
    }
    if ($rss2 === null) {
        return '';
    }
    $time = time();
    $date = date('Y-m-d', $time);
    $host = isset($zbp->host) ? rtrim($zbp->host, '/') : '';
    $target = $host . '/?' . ltrim($url, '?');
    $stamp = exyone_extra_api_feed_center_get('cmt2rss');
    if ($stamp !== null && (int)$stamp < $time) {
        $title = "【重要提示】认领过期[{$date}]";
        $rss2->addItem($title, $target, "网址{$url}将转为屏蔽", $time);
        return $rss2->saveXML();
    }
    if (!isset($zbp) || !is_object($zbp) || !method_exists($zbp, 'GetCommentList')) {
        return $rss2->saveXML();
    }
    $where = array(array('search', 'comm_HomePage', $url));
    $comments = $zbp->GetCommentList('*', $where, array('comm_ID' => 'DESC'));
    $ready = false;
    foreach ($comments as $comment) {
        if (!$ready) {
            $age = $time - (int)$comment->PostTime;
            if ($age < (int)exyone_extra_api_cfg_get('feed_center.old_comment_window', 767)) {
                $title = "【重要提示】未到生效时间[{$date}]";
                $rss2->addItem(
                    $title,
                    $target,
                    "请确保已订阅本Feed，届时将自动解除对{$url}的屏蔽",
                    $time
                );
                break;
            }
            if ($age > (int)exyone_extra_api_cfg_get('feed_center.max_comment_age', 5097600)) {
                $title = "【重要提示】太久没有新评论[{$date}]";
                $rss2->addItem(
                    $title,
                    $target,
                    "针对{$url}的认领已暂停，除非您再次发表新评论",
                    $time
                );
                break;
            }
            $ready = true;
        }
        $comment->Metas->c2rTime = $time + (int)exyone_extra_api_cfg_get('feed_center.claim_delay', 86400);
        $comment->Save();
    }
    return $rss2->saveXML();
}

// AJAX：返回评论 Feed 地址 JSON
function exyone_extra_api_feed_center_ajax()
{
    global $zbp;
    if (!exyone_extra_api_cfg_module_enabled('feed_center')
        || exyone_extra_api_cfg_get('feed_center.comment_rss_enabled', 1) != 1) {
        return;
    }
    $id = (int)exyone_extra_api_feed_center_get('cmtID');
    $data = array();
    if ($id > 0 && isset($zbp) && is_object($zbp) && method_exists($zbp, 'GetCommentByID')) {
        $comment = $zbp->GetCommentByID($id);
        if (is_object($comment) && method_exists($comment, 'GetData')) {
            $raw = $comment->GetData();
            if (is_array($raw)) {
                $data = $raw;
            }
        }
    }
    $data['Feed'] = exyone_extra_api_feed_center_feed_url();
    $whitelist = array(
        'ID' => null,
        'Content' => null,
        'LogId' => null,
        'Name' => null,
        'ParentID' => null,
        'PostTime' => null,
        'HomePage' => null,
        'Feed' => null,
        'AuthorID' => null,
    );
    $result = array_intersect_key($data, $whitelist);
    if (isset($result['Content'])) {
        $result['Content'] = exyone_extra_api_feed_center_kill_url($result['Content']);
    }
    if (function_exists('JsonReturn')) {
        JsonReturn($result);
    } else {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
    }
}

// API：最近评论数与简化列表
function exyone_extra_api_feed_center_api_comments()
{
    $limit = (int)exyone_extra_api_api_param('limit', 10);
    if ($limit <= 0) {
        $limit = 10;
    }
    if ($limit > 100) {
        $limit = 100;
    }
    $comments = exyone_extra_api_feed_center_recent_comments();
    $list = array();
    foreach ($comments as $comment) {
        if (count($list) >= $limit) {
            break;
        }
        $post = isset($comment->Post) ? $comment->Post : null;
        $list[] = array(
            'id' => isset($comment->ID) ? (int)$comment->ID : 0,
            'name' => isset($comment->Name) ? $comment->Name : '',
            'post_id' => isset($comment->LogId) ? (int)$comment->LogId : 0,
            'post_title' => is_object($post) && isset($post->Title) ? $post->Title : '',
            'post_time' => isset($comment->PostTime) ? (int)$comment->PostTime : 0,
            'homepage' => isset($comment->HomePage) ? $comment->HomePage : '',
        );
    }
    return array('count' => count($comments), 'comments' => $list);
}

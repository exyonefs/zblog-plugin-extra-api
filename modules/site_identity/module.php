<?php
/**
 * 站点身份模块：合并旧 erx_Favicon 与 WeAvatar。
 * 不读取旧 Config，所有配置统一走 exyone_extra_api_cfg_get('site_identity.*')。
 * 兼容 PHP 5.6，函数前缀统一为 exyone_extra_api_site_identity_。
 */

function exyone_extra_api_site_identity_register_assets()
{
    global $zbp;

    if (!exyone_extra_api_cfg_module_enabled('site_identity') || !function_exists('exyone_extra_api_assets_register')) {
        return;
    }

    $host = (isset($zbp) && is_object($zbp) && isset($zbp->host)) ? rtrim($zbp->host, '/') . '/' : '';
    $items = array(
        array('exyone-extra-api-site-favicon', 'favicon_enabled', 'favicon_code'),
        array('exyone-extra-api-site-apple', 'apple_enabled', 'apple_code'),
    );

    foreach ($items as $item) {
        if (exyone_extra_api_cfg_get('site_identity.' . $item[1], 0) != 1) {
            continue;
        }
        $code = (string)exyone_extra_api_cfg_get('site_identity.' . $item[2], '');
        if ($code === '') {
            continue;
        }
        // assets_print 会以 '<' 开头的 src 原样输出，因此 CSS 类型也可用于 head 声明标签。
        $code = str_replace('{$host}', $host, $code);
        exyone_extra_api_assets_register($item[0], 'css', $code, 'header');
    }
}

/** 取名称首字符，兼容未开启 mbstring 的环境。 */
function exyone_extra_api_site_identity_first_char($name)
{
    $name = (string)$name;
    if ($name === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($name, 0, 1, 'UTF-8');
    }
    $chars = preg_split('//u', $name, -1, PREG_SPLIT_NO_EMPTY);
    return ($chars && isset($chars[0])) ? $chars[0] : substr($name, 0, 1);
}

/** 按邮箱与配置生成 WeAvatar 地址。 */
function exyone_extra_api_site_identity_avatar_url($email, $name = '')
{
    $api = 'https://weavatar.com/avatar/';
    $hash = md5((string)$email);
    $default = (string)exyone_extra_api_cfg_get('site_identity.avatar_default', 'letter1');
    $name = (string)$name;

    switch ($default) {
        case 'mp':
        case 'monsterid':
        case 'robohash':
        case 'wavatar':
        case 'retro':
            $query = '?d=' . $default;
            break;
        case 'letter4':
            $query = '?d=letter&letter=' . $name;
            break;
        case 'letter1':
        default:
            $query = '?d=letter&letter=' . exyone_extra_api_site_identity_first_char($name);
            break;
    }

    $size = (int)exyone_extra_api_cfg_get('site_identity.avatar_size', 60);
    if ($size <= 0) {
        $size = 60;
    }

    return $api . $hash . $query . '&s=' . $size;
}

/** Filter_Plugin_Member_Avatar 回调：本地上传头像优先，否则使用 WeAvatar。 */
function exyone_extra_api_site_identity_avatar($member)
{
    global $zbp;

    if (!is_object($member)) {
        return '';
    }

    $preferUpload = exyone_extra_api_cfg_get('site_identity.avatar_prefer_upload', 1);
    $preferUpload = ($preferUpload === true || $preferUpload == 1
        || $preferUpload === 'open' || $preferUpload === 'on' || $preferUpload === 'true');

    if ($preferUpload && isset($member->ID) && (int)$member->ID > 0
        && isset($zbp) && is_object($zbp) && isset($zbp->usersdir)) {
        $localFile = rtrim($zbp->usersdir, '/\\') . '/avatar/' . (int)$member->ID . '.png';
        if (file_exists($localFile)) {
            return rtrim($zbp->host, '/') . '/zb_users/avatar/' . (int)$member->ID . '.png';
        }
    }

    $email = isset($member->Email) ? $member->Email : '';
    $name = '';
    if (isset($member->Alias) && $member->Alias !== '') {
        $name = $member->Alias;
    } elseif (isset($member->Name)) {
        $name = $member->Name;
    }

    return exyone_extra_api_site_identity_avatar_url($email, $name);
}

/** 读取 API 请求参数，兼容统一 API 层不可用的场景。 */
function exyone_extra_api_site_identity_request_param($key)
{
    if (function_exists('exyone_extra_api_api_param')) {
        return exyone_extra_api_api_param($key);
    }
    if (function_exists('GetVars')) {
        $value = GetVars($key, 'GET');
        if ($value === null) {
            $value = GetVars($key, 'POST');
        }
        return $value;
    }
    if (isset($_GET[$key])) {
        return $_GET[$key];
    }
    if (isset($_POST[$key])) {
        return $_POST[$key];
    }
    return null;
}

/** API: site_identity.avatar，接受 id 或 email，返回头像 URL。 */
function exyone_extra_api_site_identity_api_avatar()
{
    global $zbp;

    if (!exyone_extra_api_cfg_module_enabled('site_identity') || exyone_extra_api_cfg_get('site_identity.avatar_enabled', 1) != 1) {
        return '';
    }

    $id = exyone_extra_api_site_identity_request_param('id');
    $email = exyone_extra_api_site_identity_request_param('email');
    $member = null;

    if ($id !== null && $id !== '' && isset($zbp) && is_object($zbp)
        && method_exists($zbp, 'GetMemberByID')) {
        $member = $zbp->GetMemberByID((int)$id);
    }
    if (is_object($member)) {
        return exyone_extra_api_site_identity_avatar($member);
    }

    if ($email === null || $email === '') {
        return '';
    }

    if (isset($zbp) && is_object($zbp) && method_exists($zbp, 'GetMemberByEmail')) {
        $member = $zbp->GetMemberByEmail($email);
        if (is_object($member)) {
            return exyone_extra_api_site_identity_avatar($member);
        }
    }

    return exyone_extra_api_site_identity_avatar_url($email, $email);
}

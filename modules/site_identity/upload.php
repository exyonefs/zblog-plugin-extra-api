<?php
/**
 * 站点身份模块：favicon.ico / apple.png 上传入口。
 */

require '../../../../../zb_system/function/c_system_base.php';
require '../../../../../zb_system/function/c_system_admin.php';

$zbp->Load();

if (!$zbp->CheckRights('root')) {
    $zbp->ShowError(6);
    die();
}
if (!$zbp->CheckPlugin('exyone_toolkit')) {
    $zbp->ShowError(48);
    die();
}

if (!function_exists('exyone_toolkit_path') || !function_exists('exyone_toolkit_url')) {
    require_once dirname(__FILE__) . '/../../core/paths.php';
}

function exyone_toolkit_site_identity_upload_param($key)
{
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

function exyone_toolkit_site_identity_upload_finish($type, $message)
{
    global $zbp;
    $zbp->SetHint($type, $message);
    Redirect(exyone_toolkit_url('ui/settings.php?section=site_identity'));
    exit;
}

$type = exyone_toolkit_site_identity_upload_param('type');
if ($type !== 'favicon' && $type !== 'apple') {
    exyone_toolkit_site_identity_upload_finish('bad', '上传类型不正确');
}

$field = ($type === 'favicon') ? 'favicon.ico' : 'apple.png';
$tmpName = '';

if (isset($_FILES[$field]['tmp_name']) && is_uploaded_file($_FILES[$field]['tmp_name'])) {
    $tmpName = $_FILES[$field]['tmp_name'];
} else {
    foreach ($_FILES as $key => $file) {
        if (strpos($key, '_php') !== false) {
            continue;
        }
        if (isset($file['tmp_name']) && is_uploaded_file($file['tmp_name'])) {
            $tmpName = $file['tmp_name'];
            break;
        }
    }
}

if ($tmpName === '') {
    exyone_toolkit_site_identity_upload_finish('bad', '未检测到上传文件');
}

if ($type === 'favicon') {
    $destination = $zbp->path . 'favicon.ico';
    $success = 'Favicon 站标上传成功';
} else {
    $destination = exyone_toolkit_path('vendor/site_identity/apple.png');
    $success = 'iOS 图标上传成功';
    $directory = dirname($destination);
    if (!is_dir($directory)) {
        @mkdir($directory, 0755, true);
    }
}

if (!@move_uploaded_file($tmpName, $destination)) {
    exyone_toolkit_site_identity_upload_finish('bad', '文件写入失败，请检查目录权限');
}

exyone_toolkit_site_identity_upload_finish('good', $success);

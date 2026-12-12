<?php
require_once '../../../../../zb_system/function/c_system_base.php';
$zbp->Load();
$action='root';
if (!$zbp->CheckRights($action)) {$zbp->ShowError(6);die();}
if (!$zbp->CheckPlugin('exyone_extra_api')) {$zbp->ShowError(48);die();}
$useVersion = version_compare(PHP_VERSION, '8', '<') ? '4.17.1' : '5.5.1';
$engineFile = 'adminer-' . $useVersion . '-mysql.php';
$engineUrl = function_exists('exyone_extra_api_vendor_url') ? exyone_extra_api_vendor_url('adminer', $engineFile) : 'vendor/adminer/' . $engineFile;
setcookie('adminer_version', '0'); //阻止检查版本
?>
<!doctype html>
<html>
    <head>
        <meta charset="UTF-8">
        <title>adminer</title>
        <style>[type="submit"]{display:none}</style>
    </head>
    <body>
        loading...
        <form action="<?php echo htmlspecialchars($engineUrl, ENT_QUOTES, 'UTF-8'); ?>" method="post" id="formular">
            <input type="hidden" name="auth[driver]" value="server">
            <input type="hidden" name="auth[server]" value="<?php echo $option['ZC_MYSQL_SERVER']?>">
            <input type="hidden" name="auth[username]" value="<?php echo $option['ZC_MYSQL_USERNAME']?>">
            <input type="hidden" name="auth[password]" value="<?php echo $option['ZC_MYSQL_PASSWORD']?>">
            <input type="hidden" name="auth[db]" value="<?php echo $option['ZC_MYSQL_NAME']?>">
            <input type="submit" value="Autologin">
        </form>
        <script>
            document.getElementById('formular').submit();
        </script>
    </body>
</html>
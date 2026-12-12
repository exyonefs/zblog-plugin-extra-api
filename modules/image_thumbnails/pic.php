<?php
/**
 * 缩略图输出入口：由旧 sf_img1/pic.php 移植，使用新类名。
 */
ob_start();
require '../../../../../zb_system/function/c_system_base.php';
require '../../../../../zb_system/function/c_system_admin.php';
$zbp->Load();
if (!$zbp->CheckRights('root')) {
    ob_end_clean();
    $zbp->ShowError(6);
    die();
}
if (!$zbp->CheckPlugin('exyone_extra_api')) {
    ob_end_clean();
    $zbp->ShowError(48);
    die();
}
require_once dirname(__FILE__) . '/thumbHander.php';
require_once dirname(__FILE__) . '/sf_img1.php';
$bean = ExtraApi_ImageThumbnails::createBean();
ob_end_clean();
$bean->output();

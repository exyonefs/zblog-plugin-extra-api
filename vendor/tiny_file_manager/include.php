<?php


function ActivePlugin_TinyFileManager() {
	Add_Filter_Plugin('Filter_Plugin_Admin_ThemeMng_SubMenu', 'TinyFileManager_Admin_ThemeMng_SubMenu');
	Add_Filter_Plugin('Filter_Plugin_Admin_LeftMenu', 'TinyFileManager_Admin_LeftMenu');
}

function InstallPlugin_TinyFileManager() {

}

function UninstallPlugin_TinyFileManager() {

}

function TinyFileManager_Admin_ThemeMng_SubMenu() {
	global $zbp, $blogtheme;
	echo '<a href="' . $zbp->host . 'zb_users/plugin/exyone_extra_api/vendor/tiny_file_manager/main.php?explorer&p=' . urlencode('zb_users/theme/' . $blogtheme) . '"><span class="m-left">查看主题文件</span></a>';
}

function TinyFileManager_Admin_LeftMenu(&$m) {
	global $zbp;
	$m[] = MakeLeftMenu("root", "文件管理", $zbp->host . "zb_users/plugin/exyone_extra_api/vendor/tiny_file_manager/main.php", "nav_TinyFileManager", "aTinyFileManager", $zbp->host . "zb_users/plugin/exyone_extra_api/vendor/tiny_file_manager/logo.png");
}
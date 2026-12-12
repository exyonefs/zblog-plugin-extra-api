<?php
#注册插件


function ActivePlugin_adminer() {
    Add_Filter_Plugin('Filter_Plugin_Admin_TopMenu','adminer_Admin_TopMenu');
}
function InstallPlugin_adminer() {}
function UninstallPlugin_adminer() {}

function adminer_Admin_TopMenu(&$m){
    global $bloghost;
    array_unshift($m, MakeTopMenu("root",'<img src="'.$bloghost.'zb_users/plugin/exyone_extra_api/vendor/adminer/favicon.ico" style="margin:-3px 2px 0 -2px;vertical-align:middle;width:16px;"> 数据库管理',$bloghost."zb_users/plugin/exyone_extra_api/vendor/adminer/main.php","_blank","topmenu_adminer"));
}
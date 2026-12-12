<?php
/**
 * 编辑助手模块：移植旧 mz_AutoAlias 的自动别名与编辑器布局调整。
 * 不读取旧 Config，配置统一走 exyone_extra_api_cfg_get('editor_assistant.*')。
 * 兼容 PHP 5.6。
 */

function exyone_extra_api_editor_assistant_get_act()
{
    if (function_exists('GetVars')) {
        return GetVars('act', 'GET');
    }
    return isset($_GET['act']) ? $_GET['act'] : '';
}

/** 仅在文章编辑页注册后台样式与脚本，配置通过内联对象传给前端。 */
function exyone_extra_api_editor_assistant_register_assets()
{
    if (!exyone_extra_api_cfg_module_enabled('editor_assistant') || !function_exists('exyone_extra_api_assets_register')) {
        return;
    }
    if (exyone_extra_api_editor_assistant_get_act() !== 'ArticleEdt') {
        return;
    }

    global $zbp;
    $uid = (isset($zbp->user) && isset($zbp->user->ID)) ? (int)$zbp->user->ID : 0;
    $config = array(
        'auto_alias' => (exyone_extra_api_cfg_get('editor_assistant.auto_alias', 1) == 1),
        'alias_format' => (string)exyone_extra_api_cfg_get('editor_assistant.alias_format', '{Y}{m}{d}{timestamp}'),
        'random_length' => (int)exyone_extra_api_cfg_get('editor_assistant.random_length', 12),
        'uid' => $uid,
        'reorder_editor' => (exyone_extra_api_cfg_get('editor_assistant.reorder_editor', 1) == 1),
    );

    exyone_extra_api_assets_register(
        'exyone-extra-api-editor-assistant-css',
        'css',
        exyone_extra_api_module_url('editor_assistant', 'assets/style.css'),
        'admin_header'
    );
    exyone_extra_api_assets_register(
        'exyone-extra-api-editor-assistant-config',
        'inline',
        'window.ExtraApiEditorAssistantConfig = ' . json_encode($config) . ';',
        'admin_footer'
    );
    exyone_extra_api_assets_register(
        'exyone-extra-api-editor-assistant-js',
        'js',
        exyone_extra_api_module_url('editor_assistant', 'assets/plugin.js'),
        'admin_footer',
        array('exyone-extra-api-editor-assistant-config')
    );
}

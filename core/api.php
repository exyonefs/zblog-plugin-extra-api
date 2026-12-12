<?php
/**
 * Extra API 统一 API 基础设施
 */

function exyone_extra_api_api_respond($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function exyone_extra_api_api_auth()
{
    if (!exyone_extra_api_cfg_module_enabled('api_gateway')) {
        exyone_extra_api_api_respond(array('error' => 'api gateway disabled'), 403);
    }
    $token = GetVars('token', 'POST');
    if ($token === null || $token === '') {
        $token = GetVars('token', 'GET');
    }
    $expect = exyone_extra_api_cfg_get('api_gateway.token', '');
    if ($expect === '' || $token === null || $token === '' || !hash_equals((string)$expect, (string)$token)) {
        exyone_extra_api_api_respond(array('error' => 'invalid token'), 403);
    }
}

function exyone_extra_api_api_param($key, $default = null)
{
    $value = GetVars($key, 'POST');
    if ($value === null) {
        $value = GetVars($key, 'GET');
    }
    return $value === null ? $default : $value;
}

function exyone_extra_api_api_dispatch()
{
    exyone_extra_api_api_auth();
    $action = exyone_extra_api_api_param('action', '');

    if ($action === 'info') {
        exyone_extra_api_api_respond(array(
            'plugin' => 'exyone_extra_api',
            'version' => '2.0.0',
            'modules' => array_keys(exyone_extra_api_cfg_sections()),
        ));
    }

    if (strpos($action, '.') === false) {
        exyone_extra_api_api_respond(array('error' => 'invalid action'), 400);
    }
    list($module, $method) = explode('.', $action, 2);
    if (!exyone_extra_api_cfg_module_enabled($module)) {
        exyone_extra_api_api_respond(array('error' => 'module disabled'), 403);
    }
    $fn = 'exyone_extra_api_' . $module . '_api_' . $method;
    if (!function_exists($fn)) {
        exyone_extra_api_api_respond(array('error' => 'unknown action'), 400);
    }
    exyone_extra_api_api_respond(call_user_func($fn));
}

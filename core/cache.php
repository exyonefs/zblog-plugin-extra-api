<?php
/**
 * Extra API 统一缓存层
 */

function extra_api_cache_dir($sub = '')
{
    global $zbp;
    $base = rtrim($zbp->usersdir, '/\\') . '/cache/extra_api/';
    $dir = $base . ($sub === '' ? '' : trim(str_replace('\\', '/', $sub), '/') . '/');
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function extra_api_cache_file($key, $sub = '')
{
    return extra_api_cache_dir($sub) . md5($key) . '.cache';
}

function extra_api_cache_get($key, $ttl = 3600, $sub = '')
{
    $file = extra_api_cache_file($key, $sub);
    if (!is_readable($file)) {
        return null;
    }
    if (time() - filemtime($file) > $ttl) {
        @unlink($file);
        return null;
    }
    $data = @file_get_contents($file);
    if ($data === false) {
        return null;
    }
    $cached = @unserialize($data);
    return $cached === false ? null : $cached;
}

function extra_api_cache_set($key, $value, $ttl = 3600, $sub = '')
{
    $file = extra_api_cache_file($key, $sub);
    return @file_put_contents($file, serialize($value)) !== false;
}

function extra_api_cache_delete($key, $sub = '')
{
    $file = extra_api_cache_file($key, $sub);
    if (is_file($file)) {
        @unlink($file);
    }
}

function extra_api_cache_clear($sub = '')
{
    $dir = extra_api_cache_dir($sub);
    if (!is_dir($dir)) {
        return;
    }
    foreach (glob($dir . '*.cache') as $file) {
        @unlink($file);
    }
}

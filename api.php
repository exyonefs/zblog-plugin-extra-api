<?php
/**
 * Extra API 统一 API 入口
 */

require_once '../../../zb_system/function/c_system_base.php';

$zbp->Load();

require_once dirname(__FILE__) . '/core/api.php';

exyone_extra_api_api_dispatch();

<?php
/**
 * Extra API 运维工具统一入口
 * tool=database -> vendor/adminer/main.php
 * tool=files    -> vendor/tiny_file_manager/main.php
 */

require_once '../../../zb_system/function/c_system_base.php';
require_once '../../../zb_system/function/c_system_admin.php';

$action = 'root';
$zbp->Load();
exyone_extra_api_admin_check();

$tool = isset($_GET['tool']) ? (string)$_GET['tool'] : '';

/* vendor 内的 c_system_* 仍使用五级相对 require，先把工作目录切到对应 vendor 目录 */
if ($tool === 'database') {
    $toolDir = dirname(__FILE__) . '/vendor/adminer/';
    chdir($toolDir);
    include $toolDir . 'main.php';
    exit;
}

if ($tool === 'files') {
    $toolDir = dirname(__FILE__) . '/vendor/tiny_file_manager/';
    chdir($toolDir);
    include $toolDir . 'main.php';
    exit;
}

exyone_extra_api_admin_header('拓展工具箱 · 运维工具');

$tools = array(
    'database' => array(
        'label' => '数据库控制台',
        'desc'  => 'Adminer 数据库管理：备份、导入、导出与 SQL 执行，按 PHP 版本自动选择引擎。',
        'icon'  => 'core/assets/database.png',
    ),
    'files' => array(
        'label' => '文件管理器',
        'desc'  => 'Tiny File Manager 在线文件管理：浏览、编辑、上传、下载、压缩与解压站点文件。',
        'icon'  => 'core/assets/files.png',
    ),
);
?>
<div id="divMain">
  <div class="divHeader">运维工具</div>
  <div class="SubMenu"></div>
  <div id="divMain2">
    <table class="exyone-extra-api-table">
      <thead>
        <tr>
          <th>工具</th>
          <th class="exyone-extra-api-col-action">操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tools as $key => $item) { ?>
          <tr>
            <td>
              <div class="exyone-extra-api-table-title"><img class="exyone-extra-api-table-icon" src="<?php echo htmlspecialchars(exyone_extra_api_url($item['icon']), ENT_QUOTES, 'UTF-8'); ?>" alt=""><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?><span class="exyone-extra-api-id"><?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?></span></div>
              <div class="exyone-extra-api-table-desc"><?php echo htmlspecialchars($item['desc'], ENT_QUOTES, 'UTF-8'); ?></div>
            </td>
            <td class="exyone-extra-api-col-action">
              <?php if (exyone_extra_api_cfg_module_enabled($key === 'database' ? 'database_console' : 'file_explorer')) { ?>
                <a class="exyone-extra-api-btn" href="<?php echo htmlspecialchars(exyone_extra_api_tools_url($key), ENT_QUOTES, 'UTF-8'); ?>">打开工具</a>
              <?php } else { ?>
                <span class="exyone-extra-api-muted">模块已关闭</span>
              <?php } ?>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php
exyone_extra_api_admin_footer();

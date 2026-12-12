<?php
/**
 * Extra API 统一后台首页
 * 展示 exyone_extra_api_cfg_sections() 定义的全部能力域模块入口。
 */

require_once dirname(__FILE__) . '/../../../../zb_system/function/c_system_base.php';
require_once dirname(__FILE__) . '/../../../../zb_system/function/c_system_admin.php';

$action = 'root';
$zbp->Load();
exyone_extra_api_admin_check();

exyone_extra_api_admin_header('拓展工具箱');

$toolMap = array(
    'database_console' => 'database',
    'file_explorer'    => 'files',
);
$sections = exyone_extra_api_cfg_sections();
?>
<div id="divMain">
  <div class="divHeader">拓展工具箱</div>
  <div class="SubMenu"></div>
  <div id="divMain2">
    <table class="exyone-extra-api-table">
      <thead>
        <tr>
          <th>模块</th>
          <th class="exyone-extra-api-col-action">操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sections as $key => $section) { ?>
          <?php if ($key === 'system') { continue; } ?>
          <tr>
            <td>
              <div class="exyone-extra-api-table-title"><?php echo htmlspecialchars($section['label'], ENT_QUOTES, 'UTF-8'); ?><span class="exyone-extra-api-id"><?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?></span></div>
              <div class="exyone-extra-api-table-desc"><?php echo htmlspecialchars($section['desc'], ENT_QUOTES, 'UTF-8'); ?></div>
            </td>
            <td class="exyone-extra-api-col-action">
              <?php if (isset($toolMap[$key])) { ?>
                <a class="exyone-extra-api-btn" href="<?php echo htmlspecialchars(exyone_extra_api_tools_url($toolMap[$key]), ENT_QUOTES, 'UTF-8'); ?>">打开工具</a>
              <?php } ?>
              <a class="exyone-extra-api-link" href="<?php echo htmlspecialchars(exyone_extra_api_settings_url($key), ENT_QUOTES, 'UTF-8'); ?>">设置</a>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php
exyone_extra_api_admin_footer();

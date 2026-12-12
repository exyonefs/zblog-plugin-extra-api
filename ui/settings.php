<?php
/**
 * Exyone 工具箱 统一设置页
 * 单页展示全部配置段，按标题与字段列表分组。
 */

require_once dirname(__FILE__) . '/../../../../zb_system/function/c_system_base.php';
require_once dirname(__FILE__) . '/../../../../zb_system/function/c_system_admin.php';

$action = 'root';
$zbp->Load();
exyone_toolkit_admin_check();
exyone_toolkit_cfg_migrate_legacy();

if (!function_exists('exyone_toolkit_settings_esc')) {
    function exyone_toolkit_settings_esc($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$sections = exyone_toolkit_cfg_sections();

/* 模块自定义动作：GET act=run&section=...&action=... */
if (isset($_GET['act']) && $_GET['act'] === 'run') {
    $runSection = isset($_GET['section']) ? (string)$_GET['section'] : '';
    $runAction = isset($_GET['action']) ? preg_replace('/[^A-Za-z0-9_]/', '', (string)$_GET['action']) : '';
    if ($runSection !== '' && isset($sections[$runSection]) && $runSection !== 'system' && $runAction !== '') {
        $actionsFn = 'exyone_toolkit_' . $runSection . '_settings_actions';
        $actionFn = 'exyone_toolkit_' . $runSection . '_action_' . $runAction;
        if (function_exists($actionsFn) && function_exists($actionFn)) {
            $available = call_user_func($actionsFn);
            if (is_array($available) && isset($available[$runAction])) {
                call_user_func($actionFn);
            }
        }
    }
    Redirect(exyone_toolkit_settings_url());
}

/* 保存全部配置 */
if (isset($_POST['save'])) {
    if (function_exists('CheckIsRefererValid')) {
        CheckIsRefererValid();
    }
    $posted = isset($_POST['exyone_toolkit']) && is_array($_POST['exyone_toolkit']) ? $_POST['exyone_toolkit'] : array();
    foreach ($sections as $sectionKey => $definition) {
        foreach ($definition['fields'] as $field) {
            if (!empty($field['readonly'])) {
                continue;
            }
            $name = $field['key'];
            if (isset($posted[$sectionKey][$name])) {
                $value = $posted[$sectionKey][$name];
            } else {
                $value = $field['type'] === 'checkbox' ? '0' : '';
            }
            if ($field['type'] === 'checkbox') {
                $value = exyone_toolkit_cfg_bool($value);
            }
            exyone_toolkit_cfg_set($sectionKey . '.' . $name, $value);
        }
    }
    exyone_toolkit_cfg_save();
    foreach ($sections as $sectionKey => $definition) {
        $savedHook = 'exyone_toolkit_' . $sectionKey . '_on_settings_saved';
        if (function_exists($savedHook)) {
            call_user_func($savedHook);
        }
    }
    exyone_toolkit_admin_hint('设置已保存');
    Redirect(exyone_toolkit_settings_url());
}

exyone_toolkit_admin_header('拓展工具箱 · 设置');
?>
<div id="divMain">
  <div class="divHeader">工具设置</div>
  <div class="SubMenu"></div>
  <div id="divMain2">
    <form method="post" action="<?php echo exyone_toolkit_settings_esc(exyone_toolkit_settings_url()); ?>" class="exyone-toolkit-form">
      <input type="hidden" name="csrfToken" value="<?php echo exyone_toolkit_settings_esc($zbp->GetCSRFToken()); ?>">
      <?php foreach ($sections as $sectionKey => $definition) { ?>
        <?php if ($sectionKey === 'system') { continue; } ?>
        <section class="exyone-toolkit-section" id="section-<?php echo exyone_toolkit_settings_esc($sectionKey); ?>">
          <h3 class="exyone-toolkit-section-title"><?php echo exyone_toolkit_settings_esc($definition['label']); ?></h3>
          <?php if (!empty($definition['desc'])) { ?>
            <p class="exyone-toolkit-section-desc"><?php echo exyone_toolkit_settings_esc($definition['desc']); ?></p>
          <?php } ?>
          <?php
          $actionsFn = 'exyone_toolkit_' . $sectionKey . '_settings_actions';
          if (function_exists($actionsFn)) {
              $actions = call_user_func($actionsFn);
              if (is_array($actions) && count($actions) > 0) {
                  echo '<div class="exyone-toolkit-actions">';
                  foreach ($actions as $actionKey => $actionLabel) {
                      $url = exyone_toolkit_settings_url($sectionKey) . '&act=run&action=' . rawurlencode($actionKey);
                      echo '<a class="exyone-toolkit-btn" href="' . exyone_toolkit_settings_esc($url) . '">' . exyone_toolkit_settings_esc($actionLabel) . '</a>';
                  }
                  echo '</div>';
              }
          }
          ?>
          <div class="exyone-toolkit-panel">
            <?php foreach ($definition['fields'] as $field) { ?>
              <?php
              $key = $sectionKey . '.' . $field['key'];
              $value = exyone_toolkit_cfg_get($key, isset($field['default']) ? $field['default'] : '');
              $inputName = 'exyone_toolkit[' . $sectionKey . '][' . $field['key'] . ']';
              $inputId = 'exyone_toolkit_' . $sectionKey . '_' . $field['key'];
              $type = isset($field['type']) ? $field['type'] : 'text';
              ?>
              <div class="exyone-toolkit-field">
                <label class="exyone-toolkit-field-label"<?php if ($type !== 'table') { ?> for="<?php echo exyone_toolkit_settings_esc($inputId); ?>"<?php } ?>><?php echo exyone_toolkit_settings_esc($field['label']); ?></label>
                <div class="exyone-toolkit-field-control">
                  <?php if ($type === 'table') { ?>
                    <table class="exyone-toolkit-token-table">
                      <thead>
                        <tr>
                          <th>占位符</th>
                          <th>含义</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ((array)(isset($field['rows']) ? $field['rows'] : array()) as $row) { ?>
                          <tr>
                            <td><code><?php echo exyone_toolkit_settings_esc($row[0]); ?></code></td>
                            <td><?php echo exyone_toolkit_settings_esc($row[1]); ?></td>
                          </tr>
                        <?php } ?>
                      </tbody>
                    </table>
                  <?php } elseif (!empty($field['readonly'])) { ?>
                    <span class="exyone-toolkit-readonly" id="<?php echo exyone_toolkit_settings_esc($inputId); ?>"><?php echo exyone_toolkit_settings_esc($value); ?></span>
                  <?php } elseif ($type === 'checkbox') { ?>
                    <input type="hidden" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" value="0">
                    <input type="checkbox" id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" value="1"<?php echo ($value == 1) ? ' checked="checked"' : ''; ?>>
                  <?php } elseif ($type === 'textarea') { ?>
                    <textarea id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" rows="5"><?php echo exyone_toolkit_settings_esc($value); ?></textarea>
                  <?php } elseif ($type === 'select') { ?>
                    <select id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>">
                      <?php foreach ((array)(isset($field['options']) ? $field['options'] : array()) as $optionValue => $optionLabel) { ?>
                        <option value="<?php echo exyone_toolkit_settings_esc($optionValue); ?>"<?php echo ((string)$value === (string)$optionValue) ? ' selected="selected"' : ''; ?>><?php echo exyone_toolkit_settings_esc($optionLabel); ?></option>
                      <?php } ?>
                    </select>
                  <?php } elseif ($type === 'number') { ?>
                    <input type="number" id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" value="<?php echo exyone_toolkit_settings_esc($value); ?>">
                  <?php } else { ?>
                    <input type="text" id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" value="<?php echo exyone_toolkit_settings_esc($value); ?>">
                  <?php } ?>
                </div>
              </div>
            <?php } ?>
          </div>
        </section>
      <?php } ?>
      <p class="exyone-toolkit-submit"><input type="submit" name="save" value="保存设置" class="button"></p>
    </form>
  </div>
</div>
<?php
exyone_toolkit_admin_footer();

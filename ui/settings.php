<?php
/**
 * Extra API 统一设置页
 * 按 exyone_extra_api_cfg_sections() 渲染字段并保存到统一配置层。
 */

require_once dirname(__FILE__) . '/../../../../zb_system/function/c_system_base.php';
require_once dirname(__FILE__) . '/../../../../zb_system/function/c_system_admin.php';

$action = 'root';
$zbp->Load();
exyone_extra_api_admin_check();
exyone_extra_api_cfg_migrate_legacy();

if (!function_exists('exyone_extra_api_settings_esc')) {
    function exyone_extra_api_settings_esc($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$sections = exyone_extra_api_cfg_sections();
$section = isset($_GET['section']) ? (string)$_GET['section'] : '';
if ($section === '' || !isset($sections[$section]) || $section === 'system') {
    $section = '';
    foreach ($sections as $key => $def) {
        if ($key !== 'system') {
            $section = $key;
            break;
        }
    }
}
$definition = $sections[$section];

/* 模块自定义动作：GET act=run&section=...&action=... */
if (isset($_GET['act']) && $_GET['act'] === 'run') {
    $runAction = isset($_GET['action']) ? preg_replace('/[^A-Za-z0-9_]/', '', (string)$_GET['action']) : '';
    $actionsFn = 'exyone_extra_api_' . $section . '_settings_actions';
    if ($runAction !== '' && function_exists($actionsFn)) {
        $available = call_user_func($actionsFn);
        $actionFn = 'exyone_extra_api_' . $section . '_action_' . $runAction;
        if (is_array($available) && isset($available[$runAction]) && function_exists($actionFn)) {
            call_user_func($actionFn);
        }
    }
    Redirect(exyone_extra_api_settings_url($section));
}

/* 保存当前分区 */
if (isset($_POST['save'])) {
    if (function_exists('CheckIsRefererValid')) {
        CheckIsRefererValid();
    }
    foreach ($definition['fields'] as $field) {
        if (!empty($field['readonly'])) {
            continue;
        }
        $key = $section . '.' . $field['key'];
        if (isset($_POST[$field['key']])) {
            $value = $_POST[$field['key']];
        } else {
            $value = $field['type'] === 'checkbox' ? '0' : '';
        }
        if ($field['type'] === 'checkbox') {
            $value = exyone_extra_api_cfg_bool($value);
        }
        exyone_extra_api_cfg_set($key, $value);
    }
    exyone_extra_api_cfg_save();
    $savedHook = 'exyone_extra_api_' . $section . '_on_settings_saved';
    if (function_exists($savedHook)) {
        call_user_func($savedHook);
    }
    exyone_extra_api_admin_hint('设置已保存');
    Redirect(exyone_extra_api_settings_url($section));
}

exyone_extra_api_admin_header('拓展工具箱 · 设置');
?>
<div id="divMain">
  <div class="divHeader"><?php echo exyone_extra_api_settings_esc($definition['label']); ?></div>
  <div class="SubMenu"></div>
  <div id="divMain2">
    <?php exyone_extra_api_admin_tabs($section); ?>

    <?php
    $actionsFn = 'exyone_extra_api_' . $section . '_settings_actions';
    if (function_exists($actionsFn)) {
        $actions = call_user_func($actionsFn);
        if (is_array($actions) && count($actions) > 0) {
            echo '<div class="exyone-extra-api-actions">';
            foreach ($actions as $actionKey => $actionLabel) {
                $url = exyone_extra_api_settings_url($section) . '&act=run&action=' . rawurlencode($actionKey);
                echo '<a class="exyone-extra-api-btn" href="' . exyone_extra_api_settings_esc($url) . '">' . exyone_extra_api_settings_esc($actionLabel) . '</a> ';
            }
            echo '</div>';
        }
    }
    ?>

    <form method="post" action="<?php echo exyone_extra_api_settings_esc(exyone_extra_api_settings_url($section)); ?>" class="exyone-extra-api-form">
      <input type="hidden" name="csrfToken" value="<?php echo exyone_extra_api_settings_esc($zbp->GetCSRFToken()); ?>">
      <div class="exyone-extra-api-panel">
        <?php foreach ($definition['fields'] as $field) { ?>
          <?php
          $key = $section . '.' . $field['key'];
          $value = exyone_extra_api_cfg_get($key, isset($field['default']) ? $field['default'] : '');
          $name = $field['key'];
          $type = isset($field['type']) ? $field['type'] : 'text';
          ?>
          <div class="exyone-extra-api-field">
            <label class="exyone-extra-api-field-label"<?php if ($type !== 'table') { ?> for="exyone_extra_api_<?php echo exyone_extra_api_settings_esc($name); ?>"<?php } ?>><?php echo exyone_extra_api_settings_esc($field['label']); ?></label>
            <div class="exyone-extra-api-field-control">
              <?php if ($type === 'table') { ?>
                <table class="exyone-extra-api-token-table">
                  <thead>
                    <tr>
                      <th>占位符</th>
                      <th>含义</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ((array)(isset($field['rows']) ? $field['rows'] : array()) as $row) { ?>
                      <tr>
                        <td><code><?php echo exyone_extra_api_settings_esc($row[0]); ?></code></td>
                        <td><?php echo exyone_extra_api_settings_esc($row[1]); ?></td>
                      </tr>
                    <?php } ?>
                  </tbody>
                </table>
              <?php } elseif (!empty($field['readonly'])) { ?>
                <span class="exyone-extra-api-readonly" id="exyone_extra_api_<?php echo exyone_extra_api_settings_esc($name); ?>"><?php echo exyone_extra_api_settings_esc($value); ?></span>
              <?php } elseif ($type === 'checkbox') { ?>
                <input type="hidden" name="<?php echo exyone_extra_api_settings_esc($name); ?>" value="0">
                <input type="checkbox" id="exyone_extra_api_<?php echo exyone_extra_api_settings_esc($name); ?>" name="<?php echo exyone_extra_api_settings_esc($name); ?>" value="1"<?php echo ($value == 1) ? ' checked="checked"' : ''; ?>>
              <?php } elseif ($type === 'textarea') { ?>
                <textarea id="exyone_extra_api_<?php echo exyone_extra_api_settings_esc($name); ?>" name="<?php echo exyone_extra_api_settings_esc($name); ?>" rows="5"><?php echo exyone_extra_api_settings_esc($value); ?></textarea>
              <?php } elseif ($type === 'select') { ?>
                <select id="exyone_extra_api_<?php echo exyone_extra_api_settings_esc($name); ?>" name="<?php echo exyone_extra_api_settings_esc($name); ?>">
                  <?php foreach ((array)(isset($field['options']) ? $field['options'] : array()) as $optionValue => $optionLabel) { ?>
                    <option value="<?php echo exyone_extra_api_settings_esc($optionValue); ?>"<?php echo ((string)$value === (string)$optionValue) ? ' selected="selected"' : ''; ?>><?php echo exyone_extra_api_settings_esc($optionLabel); ?></option>
                  <?php } ?>
                </select>
              <?php } elseif ($type === 'number') { ?>
                <input type="number" id="exyone_extra_api_<?php echo exyone_extra_api_settings_esc($name); ?>" name="<?php echo exyone_extra_api_settings_esc($name); ?>" value="<?php echo exyone_extra_api_settings_esc($value); ?>">
              <?php } else { ?>
                <input type="text" id="exyone_extra_api_<?php echo exyone_extra_api_settings_esc($name); ?>" name="<?php echo exyone_extra_api_settings_esc($name); ?>" value="<?php echo exyone_extra_api_settings_esc($value); ?>">
              <?php } ?>
            </div>
          </div>
        <?php } ?>
      </div>
      <p class="exyone-extra-api-submit"><input type="submit" name="save" value="保存设置" class="button"></p>
    </form>
  </div>
</div>
<?php
exyone_extra_api_admin_footer();

<?php
/**
 * ID 回收模块：移植旧 usebreakid 的查空缺 ID 与占位行逻辑。
 * 配置统一走 extra_api_cfg_get('id_recycler.*')，兼容 PHP 5.6。
 */

function extra_api_id_recycler_register_assets()
{
    // 本模块无需注册资源。
}

function extra_api_id_recycler_table_enabled($table)
{
    $map = array(
        'Post' => 'post',
        'Category' => 'category',
        'Tag' => 'tag',
        'Comment' => 'comment',
        'Member' => 'member',
    );
    if (!isset($map[$table])) {
        return false;
    }
    return extra_api_cfg_module_enabled('id_recycler')
        && extra_api_cfg_get('id_recycler.' . $map[$table], 0) == 1;
}

function extra_api_id_recycler_post_save($post)
{
    if (extra_api_id_recycler_table_enabled('Post')) {
        extra_api_id_recycler_apply($post, 'Post');
    }
}

function extra_api_id_recycler_category_save($cate)
{
    if (extra_api_id_recycler_table_enabled('Category')) {
        extra_api_id_recycler_apply($cate, 'Category');
    }
}

function extra_api_id_recycler_tag_save($tag)
{
    if (extra_api_id_recycler_table_enabled('Tag')) {
        extra_api_id_recycler_apply($tag, 'Tag');
    }
}

function extra_api_id_recycler_comment_save($cmt)
{
    if (extra_api_id_recycler_table_enabled('Comment')) {
        extra_api_id_recycler_apply($cmt, 'Comment');
    }
}

function extra_api_id_recycler_member_save($member)
{
    if (extra_api_id_recycler_table_enabled('Member')) {
        extra_api_id_recycler_apply($member, 'Member');
    }
}

/** 新建对象未指定 ID 时复用空缺 ID，并先插入占位行。 */
function extra_api_id_recycler_apply($object, $table)
{
    global $zbp;

    if (!isset($zbp->datainfo[$table]['ID'][0]) || !isset($zbp->table[$table])) {
        return;
    }
    $fieldID = $zbp->datainfo[$table]['ID'][0];

    if (empty($object->ID)) {
        $r = extra_api_id_recycler_get_min_max_id($table, $fieldID);
        if ($r[0] > 1 || !$r[0]) {
            $object->ID = 1;
        } elseif ($id = (int)extra_api_id_recycler_get_min_gap_id($table, $fieldID)) {
            $object->ID = $id;
        }

        if ($object->ID) {
            extra_api_id_recycler_create_new_data($table, $fieldID, $object->ID);
        }
    }
}

/** 查询第一个空缺 ID。 */
function extra_api_id_recycler_get_min_gap_id($table, $field)
{
    global $zbp;
    if (!isset($zbp->table[$table])) {
        return null;
    }

    $tableName = $zbp->table[$table];
    $sql = 'select ' . $field . '+1 from ' . $tableName . ' as t1 '
        . 'where not exists(select ' . $field . ' from ' . $tableName . ' as t2 '
        . 'where t2.' . $field . '=t1.' . $field . '+1) '
        . 'and length(' . $field . ')>0 order by ' . $field . ' limit 1;';
    $res = $zbp->db->Query($sql);
    if ($res) {
        $row = array_values($res[0]);
        return isset($row[0]) ? $row[0] : null;
    }
    return null;
}

/** 按表结构填充默认值，插入占位行以占用目标 ID。 */
function extra_api_id_recycler_create_new_data($table, $fieldID, $id)
{
    global $zbp;
    if (!isset($zbp->datainfo[$table]) || !isset($zbp->table[$table])) {
        return;
    }

    $data = array($fieldID => $id);
    foreach ($zbp->datainfo[$table] as $key => $value) {
        if ($key == 'ID') {
            continue;
        }
        $f = $value[0];
        if ($value[1] == 'boolean') {
            $data[$f] = 0;
        } else {
            $data[$f] = isset($value[3]) ? $value[3] : '';
        }
    }

    $sql = $zbp->db->sql->Insert($zbp->table[$table], $data);
    $zbp->db->Insert($sql);
}

/** 查询表中最小与最大 ID。 */
function extra_api_id_recycler_get_min_max_id($table, $fieldID)
{
    global $zbp;
    if (!isset($zbp->table[$table])) {
        return array(0, 0);
    }

    $sql = $zbp->db->sql->Select($zbp->table[$table], array('MIN(' . $fieldID . ')', 'MAX(' . $fieldID . ')'));
    $res = $zbp->db->Query($sql);
    if ($res) {
        $d = array_values($res[0]);
        return array(isset($d[0]) ? $d[0] : 0, isset($d[1]) ? $d[1] : 0);
    }
    return array(0, 0);
}

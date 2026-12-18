<?php

namespace lz\admin\Controllers;


use lz\admin\Models\RoleModel;
use lz\admin\Models\UserModel;
use lz\admin\Services\UserService;
use Illuminate\Http\Request;


class SysUserController extends BaseModelController
{

    /**
     * 当前保存请求的上下文（用于唯一性校验时排除自身）
     * @var array
     */
    private $saveContext = [];

    /**
     * 路由
     * @var string
     */
    public $route = '/sys/user/';

    /**
     * 模型
     * @return \lz\admin\Models\BaseModel|array|\Illuminate\Database\Eloquent\Builder
     */
    public function getModel()
    {
        return [
            'title' => '系统用户',
            'choose_type' => '',
            'table_config' => [
                ['table' => 'sys_user', 'primary_key' => 'id', 'join' => '', 'field_1' => '', 'field_2' => '', 'synch_io' => ''],
                ['table' => 'sys_role', 'primary_key' => '', 'join' => 'left', 'field_1' => 'id', 'field_2' => 'sys_user.role_id', 'synch_io' => '']
            ],
            'cols_config' => [
                ['table' => 'sys_user', 'field' => 'id', 'alias' => '', 'title' => 'ID', 'width' => '80', 'fixed' => '', 'align' => 'center', 'sort' => '1', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_user', 'field' => 'account', 'alias' => '', 'title' => '账号', 'width' => '120', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_user', 'field' => 'nickname', 'alias' => '', 'title' => '昵称', 'width' => '120', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_role', 'field' => 'role_name', 'alias' => '', 'title' => '角色名称', 'width' => '120', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_user', 'field' => 'is_disable', 'alias' => '', 'title' => '是否禁用', 'width' => '120', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => 1, 'show_type' => ''],
                ['table' => 'sys_user', 'field' => 'created_at', 'alias' => '', 'title' => '创建时间', 'width' => '170', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
            ],
            'toolbar_config' => [
                ['title' => '新增', 'event' => 'create', 'color' => '', 'function_id' => 8]
            ],
            'tool_config' => [
                ['bind' => '', 'title' => '重置密码', 'event' => 'resetPassword', 'color' => 'layui-bg-blue', 'function_id' => 11],
                ['bind' => '', 'title' => '编辑', 'event' => 'update', 'color' => '', 'function_id' => 9],
                ['bind' => '', 'title' => '删除', 'event' => 'delete', 'color' => 'layui-bg-red', 'function_id' => 10]
            ],
            'search_config' => [
                ['table' => 'sys_role', 'field' => 'role_name', 'title' => '角色名称', 'category' => 'input', 'option' => '', 'type' => '', 'range' => '', 'show_const' => '1']
            ],
            'form_config' => [
                ['table' => 'sys_user', 'field' => 'nickname', 'title' => '昵称', 'category' => 'input', 'required' => '1', 'value' => '', 'option' => '', 'type' => 'text', 'ban_edit' => '2'],
                ['table' => 'sys_user', 'field' => 'account', 'title' => '账号', 'category' => 'input', 'required' => '1', 'value' => '', 'option' => '', 'type' => 'text', 'ban_edit' => '2'],
                ['table' => 'sys_user', 'field' => 'password_md5', 'title' => '密码', 'category' => 'input', 'required' => '1', 'value' => '', 'option' => '', 'type' => 'text', 'ban_edit' => '1'],
                ['table' => 'sys_user', 'field' => 'role_id', 'title' => '角色', 'category' => 'select', 'required' => '1', 'value' => '', 'option' => '2', 'type' => 'text', 'ban_edit' => ''],
                ['table' => 'sys_user', 'field' => 'is_disable', 'title' => '是否禁用', 'category' => 'radio', 'required' => '1', 'value' => 0, 'option' => '1', 'type' => 'text', 'ban_edit' => ''],
            ]
        ];
    }

    public function indexView()
    {
        return view('lzadmin::user.index', $this->compact());
    }


    public function saveBeforeVerify($table, $field, $value)
    {
        switch ($field) {
            case 'account':
                $verify = customVerifyAccount($value);
                if ($verify) {
                    return $verify;
                }
                //账号唯一性校验（排除自身）
                $exists = UserModel::query()->where('account', $value);
                if (!empty($this->saveContext['primary_key'])) {
                    $exists->where('id', '!=', $this->saveContext['primary_key']);
                }
                if ($exists->exists()) {
                    return '账号已存在';
                }
                return false;
            case 'password_md5':
                return customVerifyPassword($value);
            case 'role_id':
                if (!is_numeric($value) || (int)$value <= 0) {
                    return '角色不合法';
                }
                if (!RoleModel::query()->where('id', (int)$value)->exists()) {
                    return '角色不存在';
                }
                return false;
            case 'nickname':
                $value = is_string($value) ? trim($value) : '';
                if ($value === '') {
                    return '不能为空';
                }
                if (mb_strlen($value, 'UTF-8') > 10) {
                    return '长度不能超过10个字符';
                }
                return false;
            case 'is_disable':
                if (!in_array((string)$value, ['0', '1'], true)) {
                    return '只能为 0 或 1';
                }
                return false;
            default:
                return false;
        }
    }

    public function saveBeforeValueFormat($table, $field, $value)
    {
        switch ($field) {
            case "password_md5":
                return UserService::passwordEncryption($value);
            case "role_id":
            case "is_disable":
                return (int)$value;
            case "nickname":
            case "account":
                return is_string($value) ? trim($value) : $value;
            default:
                return $value;
        }

    }

    /**
     * 新增后更新缓存
     * @param Request $request
     * @return array
     * @throws \Exception
     */
    public function create(Request $request)
    {
        $this->saveContext = ['primary_key' => null];
        try {
            $result = parent::create($request);
        } finally {
            $this->saveContext = [];
        }
        if ($result['code'] == 0) {
            UserService::refreshCache($result['data']);
        }
        return $result;
    }

    /**
     * 修改后更新缓存
     * @param Request $request
     * @return array
     * @throws \Exception
     */
    public function update(Request $request)
    {
        $primary_key = $request->input('primary_key');
        $this->saveContext = ['primary_key' => $primary_key];
        try {
            $result = parent::update($request);
        } finally {
            $this->saveContext = [];
        }
        if ($result['code'] == 0) {
            UserService::refreshCache($primary_key);
        }
        return $result;
    }

    /**
     * 删除
     * @param Request $request
     * @return array
     */
    public function delete(Request $request)
    {
        $ids = $request->input('primary_key');
        $ids = is_array($ids) ? $ids : explode(',', (string)$ids);
        $idList = [];
        foreach ($ids as $id) {
            if (is_numeric($id) && (int)$id > 0) {
                $idList[] = (int)$id;
            }
        }
        $idList = array_values(array_unique($idList));
        if (empty($idList)) {
            return $this->error('请选择要删除的数据');
        }
        //禁止删除当前登录账号
        if (in_array((int)session('user_id'), $idList, true)) {
            return $this->error('不能删除当前登录账号');
        }
        $result = UserModel::query()->whereIn('id', $idList)->delete();
        if ($result === false) {
            return $this->error();
        }
        UserService::deleteCache($idList);
        return $this->success();
    }

    /**
     * 重置密码
     * @param Request $request
     * @return array
     */
    public function password(Request $request)
    {
        $id = $request->input('id');
        $password = $request->input('password');
        if ($id === null || $id === '' || !is_numeric($id)) {
            return $this->error('参数错误');
        }
        if ($verify_msg = customVerifyPassword($password)) {
            return $this->error($verify_msg);
        }
        $model = UserModel::find((int)$id);
        if (empty($model)) {
            return $this->error('数据已删除');
        }
        $model->password_md5 = UserService::passwordEncryption($password);
        $result = $model->update();
        if ($result === false) {
            return $this->error();
        }
        return $this->result($result);
    }

}

<?php

namespace lz\admin\Controllers;


use lz\admin\Models\RoleModel;
use lz\admin\Models\UserModel;
use lz\admin\Services\MenuService;
use lz\admin\Services\RoleService;
use Illuminate\Http\Request;


class SysRoleController extends BaseModelController
{

    /**
     * 路由
     * @var string
     */
    public $route = '/sys/role/';

    /**
     * 模型
     * @return \lz\admin\Models\BaseModel|array|\Illuminate\Database\Eloquent\Builder
     */
    public function getModel()
    {
        return [
            'title' => '系统角色',
            'choose_type' => '',
            'table_config' => [
                ['table' => 'sys_role', 'primary_key' => 'id', 'join' => '', 'field_1' => '', 'field_2' => '', 'synch_io' => '']
            ],
            'cols_config' => [
                ['table' => 'sys_role', 'field' => 'id', 'alias' => '', 'title' => 'ID', 'width' => '80', 'fixed' => '', 'align' => 'center', 'sort' => '1', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_role', 'field' => 'role_name', 'alias' => '', 'title' => '角色名称', 'width' => '120', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => '']
            ],
            'toolbar_config' => [
                ['title' => '新增', 'event' => 'create', 'color' => '', 'function_id' => 3]
            ],
            'tool_config' => [
                ['bind' => '', 'title' => '复制', 'event' => 'copy', 'color' => 'layui-bg-purple', 'function_id' => 6],
                ['bind' => '', 'title' => '编辑', 'event' => 'update', 'color' => '', 'function_id' => 4],
                ['bind' => '', 'title' => '删除', 'event' => 'delete', 'color' => 'layui-bg-red', 'function_id' => 5]
            ],
            'search_config' => [
                ['table' => 'sys_role', 'field' => 'role_name', 'title' => '角色名称', 'category' => 'input', 'option' => '', 'type' => '', 'range' => '', 'show_const' => '1']
            ],
        ];
    }

    public function indexView()
    {
        return view('lzadmin::role.index', $this->compact());
    }

    /**
     * 表单
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function editView(Request $request)
    {
        $id = $request->input('primary_key', 0);
        $model = null;
        $function_id = [];
        if (!empty($id)) {
            $model = RoleModel::find($id);
            if (empty($model)) {
                return response()->view('lzadmin::errors.404', [], 404);
            }
            $function_id = (array)($model->function_ids ?? []);
        }
        $menus = MenuService::getTreeDataHasFunction($function_id);
        return $this->view('lzadmin::role.edit', compact('model', 'menus'));
    }

    /**
     * 新增
     * @param Request $request
     * @return array
     */
    public function create(Request $request)
    {
        $role_name = is_string($request->input('role_name')) ? trim($request->input('role_name')) : '';
        if ($role_name === '') {
            return $this->error('角色名称不能为空');
        }
        if (($msg = $this->checkRoleName($role_name)) !== true) {
            return $this->error($msg);
        }
        $function_id = $this->formatFunctionIds($request->input('function_id'));
        $model = new RoleModel();
        $model->function_ids = $function_id;
        $model->role_name = $role_name;
        $result = $model->save();
        if ($result === false) {
            return $this->error();
        }
        RoleService::refreshCache($model->id);
        return $this->success();
    }

    /**
     * 修改
     * @param Request $request
     * @return array
     */
    public function update(Request $request)
    {
        $id = $request->input('primary_key');
        $model = RoleModel::find($id);
        if (empty($model)) {
            return $this->error('数据不存在');
        }
        $role_name = is_string($request->input('role_name')) ? trim($request->input('role_name')) : '';
        if ($role_name === '') {
            return $this->error('角色名称不能为空');
        }
        if (($msg = $this->checkRoleName($role_name)) !== true) {
            return $this->error($msg);
        }
        $function_id = $this->formatFunctionIds($request->input('function_id'));
        $model->function_ids = $function_id;
        $model->role_name = $role_name;
        $result = $model->update();
        if ($result === false) {
            return $this->error();
        }
        RoleService::refreshCache($model->id);
        return $this->success($model);
    }

    /**
     * 删除
     * @param Request $request
     * @return array
     */
    public function delete(Request $request)
    {
        $ids = $request->input('primary_key');
        $idList = $this->parseIds($ids);
        if (empty($idList)) {
            return $this->error('请选择要删除的数据');
        }
        //角色已被用户使用时禁止删除，避免用户挂空角色
        if (UserModel::query()->whereIn('role_id', $idList)->exists()) {
            return $this->error('角色已被用户使用，无法删除');
        }
        $result = RoleModel::query()->whereIn('id', $idList)->delete();
        if ($result === false) {
            return $this->error();
        }
        RoleService::deleteCache($idList);
        return $this->success();
    }

    /**
     * 复制
     * @param Request $request
     * @return array
     */
    public function copy(Request $request)
    {
        $id = $request->input('id');
        $role = RoleModel::find($id);
        if (empty($role)) {
            return $this->error('数据不存在');
        }
        $model = new RoleModel();
        // 表 role_name 为 varchar(20)，原名称过长时截断后再拼后缀，避免数据库截断或报错
        $base_name = (string)$role->role_name;
        $suffix = '【复制】';
        if (mb_strlen($base_name . $suffix, 'UTF-8') > 20) {
            $base_name = mb_substr($base_name, 0, 20 - mb_strlen($suffix, 'UTF-8'), 'UTF-8');
        }
        $model->role_name = $base_name . $suffix;
        $model->function_ids = $role->function_ids;
        $result = $model->save();
        if ($result === false) {
            return $this->error();
        }
        RoleService::refreshCache($model->id);
        return $this->success();
    }

    /**
     * 校验角色名称（表字段 role_name 为 varchar(20)）
     * @param string $role_name
     * @return true|string 通过返回 true，否则返回错误提示
     */
    private function checkRoleName($role_name)
    {
        if (mb_strlen($role_name, 'UTF-8') > 20) {
            return '角色名称长度不能超过20个字符';
        }
        return true;
    }

    /**
     * 规整权限 ID 列表（正整数、去重、排序）
     * @param mixed $function_id
     * @return array
     */
    private function formatFunctionIds($function_id)
    {
        $result = [];
        foreach ((array)$function_id as $val) {
            if (!is_numeric($val)) {
                continue;
            }
            $val = (int)$val;
            if ($val > 0) {
                $result[$val] = $val;
            }
        }
        sort($result);
        return array_values($result);
    }

    /**
     * 解析主键参数为整数数组
     * @param mixed $ids
     * @return array
     */
    private function parseIds($ids)
    {
        $ids = is_array($ids) ? $ids : explode(',', (string)$ids);
        $list = [];
        foreach ($ids as $id) {
            if (is_numeric($id) && (int)$id > 0) {
                $list[] = (int)$id;
            }
        }
        return array_values(array_unique($list));
    }

}

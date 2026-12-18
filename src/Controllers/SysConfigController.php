<?php

namespace lz\admin\Controllers;


use lz\admin\Models\ConfigModel;
use lz\admin\Services\ConfigService;
use lz\admin\Services\ModelService;
use Illuminate\Http\Request;

class SysConfigController extends BaseModelController
{

    /**
     * 当前保存请求的主键上下文（用于唯一性校验时排除自身）
     * @var array
     */
    private $saveContext = [];

    /**
     * 路由
     * @var string
     */
    public $route = '/sys/config/';

    /**
     * 模型
     * @return \lz\admin\Models\BaseModel|array|\Illuminate\Database\Eloquent\Builder
     */
    public function getModel()
    {
        return [
            'title' => '系统配置',
            'choose_type' => '',
            'table_config' => [
                ['table' => 'sys_config', 'primary_key' => 'id', 'join' => '', 'field_1' => '', 'field_2' => '', 'synch_io' => '']
            ],
            'cols_config' => [
                ['table' => 'sys_config', 'field' => 'id', 'alias' => '', 'title' => 'ID', 'width' => '80', 'fixed' => '', 'align' => 'center', 'sort' => '1', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_config', 'field' => 'index_key', 'alias' => '', 'title' => '标识', 'width' => '200', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_config', 'field' => 'title', 'alias' => '', 'title' => '标题', 'width' => '200', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_config', 'field' => 'model_id', 'alias' => '', 'title' => '模型ID', 'width' => '200', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_config', 'field' => 'data', 'alias' => '', 'title' => '配置', 'width' => '300', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_config', 'field' => 'created_at', 'alias' => '', 'title' => '创建时间', 'width' => '170', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => ''],
                ['table' => 'sys_config', 'field' => 'updated_at', 'alias' => '', 'title' => '修改时间', 'width' => '170', 'fixed' => '', 'align' => 'center', 'sort' => '', 'option' => '', 'show_type' => '']
            ],
            'toolbar_config' => [
                ['title' => '新增', 'event' => 'create', 'color' => '', 'function_id' => '']
            ],
            'tool_config' => [
                ['bind' => '', 'title' => '编辑', 'event' => 'update', 'color' => '', 'function_id' => ''],
                ['bind' => '', 'title' => '删除', 'event' => 'delete', 'color' => 'layui-bg-red', 'function_id' => '']
            ],
            'search_config' => [
                ['table' => 'sys_config', 'field' => 'index_key', 'title' => '标识', 'category' => 'input', 'option' => '', 'type' => '', 'range' => '', 'show_const' => '1'],
                ['table' => 'sys_config', 'field' => 'title', 'title' => '标题', 'category' => 'input', 'option' => '', 'type' => '', 'range' => '', 'show_const' => '1']
            ],
            'form_config' => [
                ['table' => 'sys_config', 'field' => 'index_key', 'title' => '标识', 'category' => 'input', 'required' => '1', 'value' => '', 'option' => '', 'type' => 'text', 'ban_edit' => ''],
                ['table' => 'sys_config', 'field' => 'title', 'title' => '标题', 'category' => 'input', 'required' => '1', 'value' => '', 'option' => '', 'type' => 'text', 'ban_edit' => ''],
                ['table' => 'sys_config', 'field' => 'model_id', 'title' => '模型ID', 'category' => 'input', 'required' => '1', 'value' => '', 'option' => '', 'type' => 'number', 'ban_edit' => ''],
            ]
        ];
    }

    /**
     * 保存数据前验证参数
     * @param $table
     * @param $field
     * @param $value
     * @return bool|string 返回false通过 否则返回未通过信息
     */
    public function saveBeforeVerify($table, $field, $value)
    {
        switch ($field) {
            case 'index_key':
                $value = is_string($value) ? trim($value) : '';
                if ($value === '') {
                    return '不能为空';
                }
                if (mb_strlen($value, 'UTF-8') > 20) {
                    return '长度不能超过20个字符';
                }
                if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $value)) {
                    return '只能包含字母、数字、下划线、点和横线';
                }
                $exists = ConfigModel::query()->where('index_key', $value);
                if (!empty($this->saveContext['primary_key'])) {
                    $exists->where('id', '!=', $this->saveContext['primary_key']);
                }
                if ($exists->exists()) {
                    return '标识已存在';
                }
                return false;
            case 'title':
                $value = is_string($value) ? trim($value) : '';
                if ($value === '') {
                    return '不能为空';
                }
                if (mb_strlen($value, 'UTF-8') > 20) {
                    return '长度不能超过20个字符';
                }
                return false;
            case 'model_id':
                if (!is_numeric($value) || (int)$value <= 0) {
                    return '模型ID不合法';
                }
                $model = ModelService::getModelById((int)$value);
                if (empty($model)) {
                    return '模型不存在';
                }
                return false;
            default:
                return false;
        }
    }

    /**
     * 保存数据前格式化值
     * @param $table
     * @param $field
     * @param $value
     * @return mixed
     */
    public function saveBeforeValueFormat($table, $field, $value)
    {
        switch ($field) {
            case 'index_key':
            case 'title':
                return is_string($value) ? trim($value) : $value;
            case 'model_id':
                return (int)$value;
            default:
                return $value;
        }
    }

    /**
     * 新增后刷新缓存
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
            ConfigService::refreshCache();
        }
        return $result;
    }

    /**
     * 修改后刷新缓存（index_key 可能被修改，全量刷新最可靠）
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
            ConfigService::refreshCache();
        }
        return $result;
    }

    /**
     * 删除后刷新缓存
     * @param Request $request
     * @return array
     * @throws \Exception
     */
    public function delete(Request $request)
    {
        $result = parent::delete($request);
        if ($result['code'] == 0) {
            ConfigService::refreshCache();
        }
        return $result;
    }

}

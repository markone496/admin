<?php

namespace lz\admin\Controllers;


use lz\admin\Models\ConfigModel;
use lz\admin\Services\ConfigService;
use lz\admin\Services\ModelService;
use Illuminate\Http\Request;

class SysConfigDataController extends BaseModelController
{

    /**
     * 路由
     * @var string
     */
    public $route = '/sys/configData/';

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
//                ['title' => '新增', 'event' => 'create', 'color' => '', 'function_id' => '']
            ],
            'tool_config' => [
                ['bind' => '', 'title' => '详情', 'event' => 'info', 'color' => 'layui-btn-primary', 'function_id' => '12'],
                ['bind' => '', 'title' => '编辑', 'event' => 'update', 'color' => '', 'function_id' => '13']
            ],
            'search_config' => [
                ['table' => 'sys_config', 'field' => 'index_key', 'title' => '标识', 'category' => 'input', 'option' => '', 'type' => '', 'range' => '', 'show_const' => '1'],
                ['table' => 'sys_config', 'field' => 'title', 'title' => '标题', 'category' => 'input', 'option' => '', 'type' => '', 'range' => '', 'show_const' => '1']
            ],
        ];
    }

    /**
     * 配置详情
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function editView(Request $request)
    {
        $primary_key = $request->input('primary_key', $request->input('id'));
        $model = ConfigModel::query()->where('id', $primary_key)->first();
        if (empty($model)) {
            return $this->error('数据不存在');
        }
        $data = isset($model->data) && is_array($model->data) ? $model->data : [];
        $editForm = ModelService::getModelForm($model->model_id, $data);
        return $this->view('lzadmin::config.index', compact('editForm', 'model'));
    }

    /**
     * 修改配置
     * @param Request $request
     * @return array
     */
    public function update(Request $request)
    {
        $primary_key = $request->input('primary_key', $request->input('id'));
        if (!$this->isValidKey($primary_key)) {
            return $this->error('主键不能为空');
        }
        $config = ConfigModel::query()->where('id', $primary_key)->first();
        if (empty($config)) {
            return $this->error('数据不存在');
        }
        $model = ModelService::getModelById($config->model_id);
        if (empty($model) || !is_array($model)) {
            return $this->error('模型不存在');
        }
        $data = [];
        $formConfig = isset($model['form_config']) && is_array($model['form_config']) ? $model['form_config'] : [];
        foreach ($formConfig as $item) {
            if (!is_array($item)) {
                continue;
            }
            //隐藏或只读字段不参与编辑提交
            if (($item['ban_edit'] ?? '') == 1) {
                continue;
            }
            $field = $item['field'] ?? '';
            if ($field === '') {
                continue;
            }
            $value = $request->input($field, '');
            $category = $item['category'] ?? '';
            if (!empty($item['required'])) {
                if ($this->isEmptyRequired($item, $value)) {
                    return $this->error('【' . ($item['title'] ?? $field) . '】参数必填');
                }
            }
            $value = $this->formatMultiValue($category, $value);
            $data[$field] = $value;
        }
        $result = ConfigModel::query()->where('id', $primary_key)->update(['data' => $data]);
        if ($result === false) {
            return $this->error();
        }
        ConfigService::refreshCache($config->index_key);
        return self::success([
            'data' => json_encode($data)
        ]);
    }

}

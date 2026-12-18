<?php


namespace lz\admin\Controllers;



use lz\admin\Models\OptionModel;
use lz\admin\Services\OptionService;
use Illuminate\Http\Request;

class SysOptionController extends Controller
{

    const OPTION_COLOR = [
        ['value' => 'layui-bg-red', 'title' => '红'],
        ['value' => 'layui-bg-orange', 'title' => '橙'],
        ['value' => 'layui-bg-green', 'title' => '绿'],
        ['value' => 'layui-bg-cyan', 'title' => '青'],
        ['value' => 'layui-bg-blue', 'title' => '蓝'],
        ['value' => 'layui-bg-gray', 'title' => '灰'],
    ];

    /**
     * 获取配置
     * @return array
     */
    public function getOptionConfig()
    {
        return [
            ['title' => '值', 'field' => 'value', 'width' => 100, "option" => []],
            ['title' => '标题', 'field' => 'title', 'width' => 100, "option" => []],
            ['title' => '颜色', 'field' => 'color', 'width' => 100, "option" => self::OPTION_COLOR],
        ];
    }

    public function indexView()
    {
        return $this->view('lzadmin::option.index');
    }

    /**
     * 搜索
     * @param Request $request
     * @return array
     */
    public function getList(Request $request)
    {
        $order_by_field = $request->input('order_by_field');
        $order_by_type = $request->input('order_by_type');
        $query = OptionModel::query();
        $query->select([
            'id',
            'title'
        ]);
        //排序字段与方向白名单，防止拼接任意列名
        $allowedOrderFields = ['id', 'title'];
        $allowedOrderTypes = ['asc', 'desc'];
        $orderType = is_string($order_by_type) ? strtolower($order_by_type) : '';
        if (!empty($order_by_field) && in_array($order_by_field, $allowedOrderFields, true) && in_array($orderType, $allowedOrderTypes, true)) {
            $query->orderBy($order_by_field, $orderType);
        } else {
            $query->orderBy('id', 'DESC');
        }
        $title = $request->input('title');
        if (isset($title)) {
            $query->where('title', $title);
        }
        return $this->layerPaginate($query);
    }

    /**
     * 新增
     * @param Request $request
     * @return array
     */
    public function create(Request $request)
    {
        $title = is_string($request->input('title')) ? trim($request->input('title')) : '';
        if ($title === '') {
            return $this->error('请填写选项名称');
        }
        $model = new OptionModel();
        $model->title = $title;
        $model->option_config = [];
        $model->action = '';
        $result = $model->save();
        if ($result === false) {
            return $this->error();
        }
        OptionService::refreshCache($model->id);
        return $this->success();
    }

    /**
     * 修改
     * @param Request $request
     * @return array
     */
    public function update(Request $request)
    {
        $id = $request->input('id');
        $field = $request->input('field');
        $value = $request->input('value');
        //字段白名单，避免任意字段赋值
        if (!in_array($field, ['title'], true)) {
            return $this->error('不允许修改该字段');
        }
        $model = OptionModel::find($id);
        if (empty($model)) {
            return $this->error('选项不存在');
        }
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            return $this->error('选项名称不能为空');
        }
        $model->$field = $value;
        $result = $model->update();
        if ($result === false) {
            return $this->error();
        }
        OptionService::refreshCache($id);
        return $this->success();
    }

    /**
     * 删除
     * @param Request $request
     * @return array
     */
    public function delete(Request $request)
    {
        $id = $request->input('id');
        $model = OptionModel::find($id);
        if (empty($model)) {
            return $this->error('选项不存在');
        }
        $result = $model->delete();
        if ($result === false) {
            return $this->error();
        }
        OptionService::deleteCache($id);
        return $this->success();
    }

    /**
     * 模型配置页
     * @param Request $request
     * @return array|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function config(Request $request)
    {
        $id = $request->input('id');
        $option = OptionModel::find($id);
        if (empty($option)) {
            return $this->error('数据不存在');
        }
        $config = $this->getOptionConfig();
        return $this->view('lzadmin::option.config', compact('config', 'option'));
    }

    /**
     * 修改模型配置
     * @param Request $request
     * @return array
     */
    public function updateConfig(Request $request)
    {
        $id = (int)$request->input('id');
        $action = $request->input('action');
        $option_config = (array)$request->input('option_config');
        $model = OptionModel::find($id);
        if (empty($model)) {
            return $this->error('选项不存在');
        }
        //action 为空表示使用自身 option_config；非空时必须为 lz\admin\Services 命名空间下的合法 public static 方法
        $action = is_string($action) ? trim($action) : '';
        if ($action !== '' && OptionService::parseAction($action) === null) {
            return $this->error('action 格式不正确');
        }
        $model->action = $action;
        $allowedColors = array_column(self::OPTION_COLOR, 'value');
        $allowedFields = array_column($this->getOptionConfig(), 'field');
        $data = [];
        foreach ($option_config as $key => $vals) {
            if (!is_array($vals)) {
                continue;
            }
            foreach ($vals as $index => $val) {
                $data[$index][$key] = $val ?? '';
            }
        }
        $rows = [];
        foreach ($data as $row) {
            $filtered = [];
            foreach ($allowedFields as $allowedField) {
                $val = array_key_exists($allowedField, $row) ? $row[$allowedField] : '';
                $val = is_scalar($val) || $val === null ? (string)$val : '';
                if ($allowedField === 'color' && !in_array($val, $allowedColors, true)) {
                    $val = '';
                }
                $filtered[$allowedField] = $val;
            }
            //过滤整行为空的记录
            if ($filtered['value'] !== '' || $filtered['title'] !== '') {
                $rows[] = $filtered;
            }
        }
        $model->option_config = $rows;
        $result = $model->update();
        if ($result === false) {
            return $this->error();
        }
        OptionService::refreshCache($id);
        return $this->success();
    }
}

<?php


namespace lz\admin\Controllers;


use lz\admin\Services\FormService;
use lz\admin\Services\ModelService;
use lz\admin\Services\OptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BaseModelController extends Controller
{
    /**
     * 模型ID
     * @var int
     */
    public $model_id = 0;


    /**
     * 路由
     * @var string
     */
    public $route = '';

    /**
     * 选项徽章颜色白名单
     */
    const ALLOWED_BADGE_COLORS = [
        'layui-bg-red',
        'layui-bg-orange',
        'layui-bg-green',
        'layui-bg-cyan',
        'layui-bg-blue',
        'layui-bg-black',
        'layui-bg-gray',
        'layui-bg-purple',
    ];

    /**
     * 获取模型数据
     * @return \lz\admin\Models\BaseModel|\Illuminate\Database\Eloquent\Builder
     * @throws \Exception
     */
    public function getModel()
    {
        if ($this->model_id < 0) {
            throw new \Exception("请先设置模型ID");
        }
        $model = ModelService::getModelById($this->model_id);
        if (empty($model)) {
            throw new \Exception("模型不存在");
        }
        return $model;
    }

    /**
     * 顶部按钮
     * @param $toolbar_config
     * @return array
     */
    protected function toolbar($toolbar_config)
    {
        $data = [];
        foreach ((array)$toolbar_config as $item) {
            //权限过滤
            $function_id = (int)($item['function_id'] ?? 0);
            if (!empty($function_id) && !isAuth($function_id)) {
                continue;
            }
            $data[] = [
                'title' => $item['title'] ?? '',
                'event' => $item['event'] ?? '',
                'color' => $item['color'] ?? ''
            ];
        }
        return $data;
    }

    /**
     * 行按钮
     * @param $tool_config
     * @return array
     */
    protected function tool($tool_config)
    {
        $data = [];
        foreach ((array)$tool_config as $item) {
            //权限过滤
            $function_id = (int)($item['function_id'] ?? 0);
            if (!empty($function_id) && !isAuth($function_id)) {
                continue;
            }
            if (empty($item['bind'])) {
                $data[$item['event']] = [
                    'title' => $item['title'] ?? '',
                    'event' => $item['event'] ?? '',
                    'color' => $item['color'] ?? '',
                    'data' => []
                ];
            } else {
                if (empty($data[$item['bind']])) {
                    continue;
                }
                //追加分割线
                if (!empty($data[$item['bind']]['data'])) {
                    $data[$item['bind']]['data'][] = [
                        'type' => '-'
                    ];
                }
                $data[$item['bind']]['data'][] = [
                    'title' => $item['title'] ?? '',
                    'event' => $item['event'] ?? ''
                ];
            }
        }
        return $data;
    }

    /**
     * 列表字段
     * @param $colsConfig
     * @param $tool
     * @param $choose_type
     * @return array
     */
    public function cols($colsConfig, $tool, $choose_type)
    {
        $config = [];
        switch ($choose_type) {
            case 'checkbox':
                $config[] = [
                    'type' => 'checkbox',
                    'fixed' => 'left'
                ];
                break;
            case 'radio':
                $config[] = [
                    'type' => 'radio',
                    'fixed' => 'left'
                ];
                break;
            default:
                break;
        }
        foreach ((array)$colsConfig as $item) {
            if (!empty($item['function_id']) && !isAuth((int)$item['function_id'])) {
                continue;
            }
            $field = empty($item['alias']) ? $item['field'] : $item['alias'];
            $temp = [
                'field' => $field,
                'title' => $item['title'] ?? '',
                'width' => empty($item['width']) ? 100 : $item['width'],
                'align' => $item['align'] ?? '',
                'fixed' => $item['fixed'] ?? '',
                'sort' => $item['sort'] ?? '',
                'escape' => !empty($item['escape']) ? false : true
            ];
            if (!empty($item['show_type'])) {
                $temp['escape'] = false;
            }
            if (!empty($item['option'])) {
                $temp['escape'] = false;
            }
            if (!empty($item['event'])) {
                $temp['event'] = $item['event'];
            }
            $config[] = $temp;
        }
        if (!empty($tool)) {
            $config[] = [
                'title' => '#',
                'width' => count($tool) * 90,
                'align' => 'center',
                'toolbar' => '#toolbar',
                'fixed' => 'right'
            ];
        }
        return $config;
    }

    /**
     * 搜索表单
     * @param $searchConfig
     * @return array
     */
    private function search($searchConfig)
    {
        $constForm = $otherForm = [];
        foreach ((array)$searchConfig as $item) {
            $type = $item['type'] ?? null;
            $range = $item['range'] ?? false;
            $option = [];
            if (!empty($item['option'])) {
                $option = OptionService::getOptionById($item['option']);
            }
            $html = FormService::formRender($item['category'], $item['title'] ?? '', $item['field'] ?? '', true, null, false, $type, $range, $option, '', '');
            $otherForm[] = $html;
            if (!empty($item['show_const'])) {
                $constForm[] = str_replace('layui-input-block', 'layui-input-inline', $html);
            }
        }
        return [
            'const' => $constForm,
            'other' => $otherForm,
        ];
    }

    /**
     * 初始化数据
     * @return array
     * @throws \Exception
     */
    protected function compact()
    {
        $model = $this->getModel();
        $model_id = $this->model_id;
        //模型名称
        $title = $model['title'];
        //顶部按钮
        $toolbar = $this->toolbar($model['toolbar_config']);
        //行按钮
        $tool = $this->tool($model['tool_config']);
        //列
        $cols = $this->cols($model['cols_config'], $tool, $model['choose_type']);
        //搜索
        $search = $this->search($model['search_config']);
        //主键
        $primary_key = $model['table_config'][0]['primary_key'] ?? '';
        //路由
        $route = $this->route;
        $data = compact('model_id', 'title', 'route', 'search', 'cols', 'toolbar', 'tool', 'primary_key');
        //主表是否按月分表
        if (!empty($model['table_config'][0]['is_month'])) {
            $data['month'] = date('Y-m');
        }
        return $data;
    }

    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     * @throws \Exception
     */
    public function indexView()
    {
        $view = 'lzadmin::layouts.index';
        //模型自定义脚本视图（支持发布到 resources/views/vendor/lzadmin 或 resources/views/lzadmin）
        $custom_view = 'lzadmin::script.' . $this->model_id;
        if (view()->exists($custom_view)) {
            $view = $custom_view;
        }
        return view($view, $this->compact());
    }

    /**
     * 详情页
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     * @throws \Exception
     */
    public function infoView(Request $request)
    {
        $model = $this->getModel();
        $primary_key = $request->input('primary_key');
        $infoConfig = (array)$model['info_config'];
        $data = [];
        $tables = [];
        foreach ($infoConfig as $item) {
            if (empty($tables[$item['table']])) {
                $tables[$item['table']] = [];
            }
            $tables[$item['table']][] = $item['field'];
        }
        $is_month = !empty($model['table_config'][0]['is_month']);
        foreach ($model['table_config'] as $index => $item) {
            if (!empty($tables[$item['table']])) {
                $field = $index ? $item['field_1'] : $item['primary_key'];
                if ($index == 0) {
                    $tableName = $this->getPrimaryTableName($item);
                } elseif ($is_month || !empty($item['is_month'])) {
                    $tableName = $this->getPrimaryTableName($item);
                } else {
                    $tableName = $item['table'];
                }
                $arr = (array)DB::table($tableName)->where($field, $primary_key)->select($tables[$item['table']])->first();
                $data = array_merge($data, $arr);
            }
        }
        foreach ($infoConfig as $key => &$item) {
            $item['ban_edit'] = 2;
            $item['required'] = '';
            if (isset($data[$item['field']])) {
                $value = $data[$item['field']];
                if (in_array($item['category'] ?? '', ['checkbox', 'imageUploadMultiple'])) {
                    $value = is_string($value) ? json_decode($value) : $value;
                }
                $infoConfig[$key]['value'] = $value;
            }
        }
        unset($item);
        $editForm = $this->edit($infoConfig, true);
        return $this->view('lzadmin::sys.edit', compact('editForm'));
    }

    /**
     * 获取实际查询的表名（按月分表时按 month 参数拼接 _YYYYmm）
     * @param array $config
     * @return string
     */
    protected function getPrimaryTableName($config)
    {
        if (empty($config['is_month'])) {
            return $config['table'];
        }
        $month = request('month');
        if (empty($month) || !is_string($month) || !preg_match('/^\d{4}-?\d{1,2}$/', $month)) {
            $month = date('Ym');
        } else {
            $month = date('Ym', strtotime($month));
        }
        $table_name = $config['table'];
        $lastUnderscorePosition = strrpos($table_name, '_');
        if ($lastUnderscorePosition !== false) {
            // 截取字符串，保留最后一个下划线之前的部分
            $table_name = substr($table_name, 0, $lastUnderscorePosition);
        }
        return $table_name . '_' . $month;
    }

    /**
     * 查询QUERY
     * @param $tableConfig
     * @param $colsConfig
     * @return \Illuminate\Database\Query\Builder
     */
    protected function query($tableConfig, $colsConfig)
    {
        $tableNameOne = $tableConfig[0]['table'];
        $primaryTableName = $this->getPrimaryTableName($tableConfig[0]);
        $query = DB::table($primaryTableName);
        $arr_count = count($tableConfig);
        if ($arr_count > 1) {
            for ($i = 1; $i < $arr_count; $i++) {
                $item = $tableConfig[$i];
                $field_2 = explode('.', $item['field_2']);
                if ($field_2[0] == $tableNameOne) {
                    $joinField = $primaryTableName . '.' . $field_2[1];
                } else {
                    $joinField = $item['field_2'];
                }
                switch ($item['join']) {
                    case 'left':
                        $query->leftJoin($item['table'], $item['table'] . '.' . $item['field_1'], $joinField);
                        break;
                    case 'right':
                        $query->rightJoin($item['table'], $item['table'] . '.' . $item['field_1'], $joinField);
                        break;
                    case 'inner':
                        $query->join($item['table'], $item['table'] . '.' . $item['field_1'], $joinField);
                        break;
                    default:
                        break;
                }

            }
        }
        $select = [];
        foreach ($colsConfig as $cols) {
            if ($cols['table'] == $tableNameOne) {
                $field = $primaryTableName . '.' . $cols['field'];
            } else {
                $field = $cols['table'] . '.' . $cols['field'];
            }
            if (!empty($cols['alias'])) {
                $field .= ' as ' . $cols['alias'];
            }
            $select[] = $field;
        }
        $query->select($select);
        return $query;
    }

    /**
     * 获取排序字段
     * @param $field
     * @param $model
     * @return string
     */
    private function getOrderByField($field, $model)
    {
        $cols = $model['cols_config'];
        $primaryTableName = $this->getPrimaryTableName($model['table_config'][0]);
        $orderByField = '';
        foreach ($cols as $col) {
            if (!empty($col['alias']) && $field == $col['alias']) {
                if ($col['table'] == $model['table_config'][0]['table']) {
                    $tableName = $primaryTableName;
                } else {
                    $tableName = $col['table'];
                }
                $orderByField = $tableName . '.' . $col['field'];
                break;
            }
        }
        if (!empty($orderByField)) {
            return $orderByField;
        }
        foreach ($cols as $col) {
            if ($field == $col['field']) {
                if ($col['table'] == $model['table_config'][0]['table']) {
                    $tableName = $primaryTableName;
                } else {
                    $tableName = $col['table'];
                }
                $orderByField = $tableName . '.' . $col['field'];
                break;
            }
        }
        return $orderByField;
    }

    /**
     * 查询
     * @param Request $request
     * @return array
     * @throws \Exception
     */
    public function getList(Request $request)
    {
        $model = $this->getModel();
        $query = $this->query($model['table_config'], $model['cols_config']);
        //排序
        $order_by_field = $request->input('order_by_field');
        $order_by_type = strtolower((string)$request->input('order_by_type', 'desc'));
        if (!in_array($order_by_type, ['asc', 'desc'], true)) {
            $order_by_type = 'desc';
        }
        $primaryTableName = $this->getPrimaryTableName($model['table_config'][0]);
        $orderField = '';
        if ($order_by_field) {
            //只允许按配置的列排序，避免 orderBy 注入
            $orderField = $this->getOrderByField($order_by_field, $model);
        }
        if (!empty($orderField)) {
            $query->orderBy($orderField, $order_by_type);
        } else {
            $query->orderBy($primaryTableName . '.' . $model['table_config'][0]['primary_key'], 'DESC');
        }
        //搜索
        foreach ((array)$model['search_config'] as $item) {
            $item_table = $item['table'] ?? '';
            $item_field = $item['field'] ?? '';
            if ($item_table === '' || $item_field === '') {
                continue;
            }
            $value = $request->input($item_field);
            if (isset($value)) {
                if ($item_table == $model['table_config'][0]['table']) {
                    $field = $primaryTableName . '.' . $item_field;
                } else {
                    $field = $item_table . '.' . $item_field;
                }
                switch ($item['search_type'] ?? 0) {
                    case 1://模糊
                        $query->where($field, 'LIKE', '%' . $value . '%');
                        break;
                    case 2://时间范围
                        $range = is_array($value) ? $value : explode(' - ', (string)$value);
                        if (count($range) === 2 && $range[0] !== '' && $range[1] !== '') {
                            $query->whereBetween($field, [$range[0], $range[1]]);
                        }
                        break;
                    case 3://单包含
                        $values = is_array($value) ? $value : explode(',', (string)$value);
                        $values = array_values(array_filter(array_map('trim', $values), 'strlen'));
                        if (!empty($values)) {
                            $query->whereIn($field, $values);
                        }
                        break;
                    case 4://JSON 包含（参数化绑定，避免注入）
                        if (!preg_match('/^[a-zA-Z0-9_.]+$/', $field)) {
                            break;
                        }
                        $values = is_array($value) ? $value : explode(',', (string)$value);
                        $values = array_values(array_filter(array_map('trim', $values), 'strlen'));
                        if (!empty($values)) {
                            $query->where(function ($query) use ($field, $values) {
                                foreach ($values as $val) {
                                    $query->orWhereRaw("JSON_CONTAINS({$field}, ?, '$')", [json_encode((string)$val)]);
                                }
                            });
                        }
                        break;
                    default:
                        $query->where($field, $value);
                        break;
                }

            }
        }
        return $this->layerPaginate($query);
    }

    /**
     * 格式化列表数据
     * @param $data
     * @throws \Exception
     */
    public function layerPaginateDataFormat(&$data)
    {
        $model = $this->getModel();
        foreach ($data as &$datum) {
            $this->modelFormat($datum, $model);
        }
    }

    /**
     * 校验链接是否安全（允许 http/https 或站内相对路径）
     * @param string $url
     * @return bool
     */
    protected function isSafeUrl($url)
    {
        $url = trim((string)$url);
        if ($url === '') {
            return false;
        }
        //相对路径（不是 // 协议相对地址）
        if ($url[0] === '/' && (strlen($url) < 2 || $url[1] !== '/')) {
            return true;
        }
        $scheme = parse_url($url, PHP_URL_SCHEME);
        return $scheme !== false && $scheme !== null && in_array(strtolower($scheme), ['http', 'https'], true);
    }

    /**
     * 格式化数据
     * @param $datum
     * @param $model
     * @return array
     */
    protected function modelFormat(&$datum, $model)
    {
        if (empty($datum)) {
            return;
        }
        $options = [];
        $optionFields = [];
        $formatTypeFields = [];
        foreach ($model['cols_config'] as $cols) {
            $field = empty($cols['alias']) ? $cols['field'] : $cols['alias'];
            $option = (int)($cols['option'] ?? 0);
            if (!empty($option)) {
                $optionFields[$field] = $option;
                if (empty($options[$option])) {
                    $options[$option] = OptionService::getOptionById($option);
                }
                continue;
            }
            if (!empty($cols['show_type'])) {
                $formatTypeFields[$field] = $cols['show_type'];
            }
        }
        if (!empty($optionFields) || !empty($formatTypeFields)) {
            foreach ($optionFields as $field => $option) {
                if (!empty($options[$option])) {
                    $value = $datum->$field;
                    if ($value === null || $value === '') {
                        continue;
                    }
                    // 多值字段（checkbox / xmSelect）存为 JSON 数组，单值字段存为标量
                    $decoded = is_string($value) ? json_decode($value, true) : null;
                    if (is_array($decoded)) {
                        $temp_arr = [];
                        foreach ($decoded as $val) {
                            if (!is_array($val) && isset($options[$option][(string)$val])) {
                                $obj = $options[$option][(string)$val];
                                $color = $this->safeBadgeColor($obj['color'] ?? '');
                                $title = e($obj['title'] ?? '');
                                $temp_arr[] = "<span style='margin-top: 5px' class='layui-badge {$color}'>{$title}</span>";
                            }
                        }
                        $datum->$field = implode(' ', $temp_arr);
                    } else {
                        if (!empty($options[$option][$value])) {
                            $obj = $options[$option][$value];
                            $color = $this->safeBadgeColor($obj['color'] ?? '');
                            $title = e($obj['title'] ?? '');
                            // 用唯一占位符替换，避免原值包含在标题中（如“否”在“是”中）时被替换两次
                            $placeholder = '__lzbadge_' . substr(md5((string)$value), 0, 8) . '__';
                            $badge = "<span style='margin-top: 5px' class='layui-badge {$color}'>{$title}</span>";
                            $datum->$field = str_replace($placeholder, $badge, str_replace((string)$value, $placeholder, (string)$datum->$field));
                        }
                    }
                }
            }
            foreach ($formatTypeFields as $field => $type) {
                if (empty($datum->$field)) {
                    continue;
                }
                switch ($type) {
                    case 'url':
                        $url = (string)$datum->$field;
                        if ($this->isSafeUrl($url)) {
                            $safe_url = e($url);
                            $datum->$field = "<a target='_blank' rel='noopener noreferrer' style='color: #1e9fff!important' href='{$safe_url}'>{$safe_url}</a>";
                        } else {
                            $datum->$field = e($url);
                        }
                        break;
                    case 'image':
                        $url = (string)$datum->$field;
                        if ($this->isSafeUrl($url)) {
                            $safe_url = e($url);
                            $datum->$field = "<div class='image-show-box'><img src='{$safe_url}'></div>";
                        } else {
                            $datum->$field = e($url);
                        }
                        break;
                    case 'imageMultiple':
                        $images = json_decode((string)$datum->$field, true);
                        if (!is_array($images)) {
                            $images = [];
                        }
                        $temp = "<div class='image-show-box'>";
                        foreach ($images as $image) {
                            if (is_string($image) && $this->isSafeUrl($image)) {
                                $safe_url = e($image);
                                $temp .= "<img src='{$safe_url}'>";
                            }
                        }
                        $temp .= '</div>';
                        $datum->$field = $temp;
                        break;
                }
            }
        }
    }

    /**
     * 仅允许白名单内的徽章颜色，防止样式属性注入
     * @param string $color
     * @return string
     */
    protected function safeBadgeColor($color)
    {
        $color = (string)$color;
        if (in_array($color, self::ALLOWED_BADGE_COLORS, true)) {
            return $color;
        }
        if (preg_match('/^layui-bg-[a-z]+$/', $color)) {
            return $color;
        }
        return 'layui-bg-gray';
    }

    /**
     * 编辑表单渲染
     * @param $config
     * @param $edit_status
     * @return array
     */
    protected function edit($config, $edit_status)
    {
        $editForm = [];
        foreach ($config as $item) {
            if (!empty($item['function_id']) && !isAuth((int)$item['function_id'])) {
                continue;
            }
            $value = $item['value'] ?? null;
            $type = $item['type'] ?? null;
            $option = [];
            if (!empty($item['option'])) {
                $option = OptionService::getOptionById($item['option']);
            }
            $field = ($item['table'] ?? '') . "[{$item['field']}]";
            $ban_edit = ($edit_status && ($item['ban_edit'] ?? '') == 2 ? true : false);
            $editForm[] = FormService::formRender($item['category'], $item['title'], $field, true, $value, $item['required'] ?? '', $type, false, $option, '', $ban_edit);
        }
        return $editForm;
    }

    /**
     * 按按钮事件名查找该模型按钮绑定的权限ID
     * @param string $event 按钮事件名（create/update/delete/batchUpdate）
     * @param array $model 模型配置
     * @return int 未配置时返回 0
     */
    protected function findButtonFunctionId($event, $model)
    {
        foreach (['toolbar_config', 'tool_config'] as $key) {
            foreach ((array)($model[$key] ?? []) as $item) {
                if (!is_array($item)) {
                    continue;
                }
                if (($item['event'] ?? '') === $event) {
                    return (int)($item['function_id'] ?? 0);
                }
            }
        }
        return 0;
    }

    /**
     * 校验表单字段权限：配置了 function_id 的字段无权限时不允许提交
     * @param array $item 表单字段配置
     * @return bool
     */
    protected function checkFieldAuth($item)
    {
        $function_id = (int)($item['function_id'] ?? 0);
        if (empty($function_id)) {
            return true;
        }
        return isAuth($function_id);
    }

    /**
     * 校验保存动作（新增/编辑/删除/批量）对应的按钮权限
     * 仅当模型为该动作按钮配置了 function_id 时才校验（为空视为未配置权限）
     * @param string $action 按钮事件名
     * @param array $model 模型配置
     * @return bool
     */
    protected function checkActionAuth($action, $model)
    {
        $function_id = $this->findButtonFunctionId($action, $model);
        if (empty($function_id)) {
            return true;
        }
        return isAuth($function_id);
    }

    /**
     * 无权限访问提示（GET 请求返回 403 视图）
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    protected function forbiddenView()
    {
        return response()->view('lzadmin::errors.403', [], 403);
    }

    /**
     * 表单页
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     * @throws \Exception
     */
    public function editView(Request $request)
    {
        $model = $this->getModel();
        $primary_key = $request->input('primary_key');
        $formConfig = (array)$model['form_config'];
        $edit_status = false;
        //同一路由承载多种表单场景（新增 / 编辑 / 批量），按场景做细粒度权限校验：
        //避免“只有查看权限却能打开新增表单”或“只有新增权限却能打开编辑表单”。
        //仅当模型为按钮配置了对应 function_id 时才校验（为空视为未配置权限，保持旧行为）。
        $scene = 'create';
        if (!empty($primary_key)) {
            $scene = 'update';
        } elseif ($request->input('type') == 'batch') {
            $scene = 'batchUpdate';
        }
        $sceneFunctionId = $this->findButtonFunctionId($scene, $model);
        if (!empty($sceneFunctionId) && !isAuth((int)$sceneFunctionId)) {
            return $this->forbiddenView();
        }
        if (!empty($primary_key) && is_scalar($primary_key)) {
            $edit_status = true;
            $data = [];
            $tables = [];
            foreach ($formConfig as $item) {
                if (($item['ban_edit'] ?? '') == 1) {
                    continue;
                }
                if (empty($tables[$item['table']])) {
                    $tables[$item['table']] = [];
                }
                $tables[$item['table']][] = $item['field'];
            }
            $is_month = !empty($model['table_config'][0]['is_month']);
            foreach ($model['table_config'] as $index => $item) {
                if (!empty($tables[$item['table']])) {
                    $field = $index ? $item['field_1'] : $item['primary_key'];
                    if ($index == 0 || $is_month || !empty($item['is_month'])) {
                        $tableName = $this->getPrimaryTableName($item);
                    } else {
                        $tableName = $item['table'];
                    }
                    $arr = (array)DB::table($tableName)->where($field, $primary_key)->select($tables[$item['table']])->first();
                    $data = array_merge($data, $arr);
                }
            }
            foreach ($formConfig as $key => &$item) {
                if (($item['ban_edit'] ?? '') == 1) {
                    unset($formConfig[$key]);
                    continue;
                }
                $formConfig[$key]['value'] = null;
                if (isset($data[$item['field']])) {
                    $value = $data[$item['field']];
                    if (in_array($item['category'] ?? '', ['checkbox', 'imageUploadMultiple'])) {
                        $value = is_string($value) ? json_decode($value) : $value;
                    }
                    $formConfig[$key]['value'] = $value;
                }
            }
            unset($item);
        }
        if ($request->input('type') == 'batch') {
            foreach ($formConfig as $key => &$item) {
                $item['required'] = '';
                if (($item['ban_edit'] ?? '') == 1) {
                    unset($formConfig[$key]);
                    continue;
                }
            }
            unset($item);
        }
        $editForm = $this->edit($formConfig, $edit_status);
        return $this->view('lzadmin::sys.edit', compact('editForm'));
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
        return false;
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
        return $value;
    }

    /**
     * 校验必填项（含空字符串、空数组、富文本空内容）
     * @param array $item
     * @param mixed $value
     * @return bool
     */
    protected function isEmptyRequired($item, $value)
    {
        if (!isset($value)) {
            return true;
        }
        if (is_array($value)) {
            $filtered = array_filter($value, function ($v) {
                return $v !== null && $v !== '';
            });
            return empty($filtered);
        }
        if (is_string($value) && trim($value) === '') {
            return true;
        }
        if (($item['category'] ?? '') == 'editor') {
            $text = trim(str_replace('&nbsp;', '', strip_tags((string)$value)));
            if ($text === '') {
                return true;
            }
        }
        return false;
    }

    /**
     * 格式化多值字段与 xmSelect 字段为 JSON 字符串
     * @param string $category
     * @param mixed $value
     * @return mixed
     */
    protected function formatMultiValue($category, $value)
    {
        if (in_array($category, ['checkbox', 'imageUploadMultiple'], true)) {
            if ($value === null || $value === '') {
                $value = [];
            } elseif (!is_array($value)) {
                $value = [$value];
            }
            $valueData = [];
            foreach ($value as $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $valueData[] = is_scalar($val) ? (string)$val : $val;
            }
            return json_encode($valueData, JSON_UNESCAPED_UNICODE);
        }
        if ($category == 'xmSelect') {
            if (is_array($value)) {
                $value = array_filter($value, function ($v) {
                    return $v !== null && $v !== '';
                });
                $value = array_values($value);
            } else {
                $value = (string)$value;
                $value = $value === '' ? [] : explode(',', $value);
            }
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return $value;
    }

    /**
     * 解析主键值
     * @param mixed $value
     * @return bool
     */
    protected function isValidKey($value)
    {
        if (is_int($value)) {
            return true;
        }
        if (!is_string($value)) {
            return false;
        }
        return $value !== '' && preg_match('/^[0-9a-zA-Z_\-]+$/', $value) === 1;
    }

    /**
     * 新增
     * @param Request $request
     * @return array
     * @throws \Exception
     */
    public function create(Request $request)
    {
        $model = $this->getModel();
        if (!$this->checkActionAuth('create', $model)) {
            return $this->error('无权访问');
        }
        if (!empty($model['table_config'][0]['is_month'])) {
            return self::error('分月表不支持增删改');
        }
        $models = [];
        foreach ((array)$model['form_config'] as $item) {
            if (($item['ban_edit'] ?? '') == 1) {
                continue;
            }
            if (!$this->checkFieldAuth($item)) {
                continue;
            }
            $table = $item['table'];
            $field = $item['field'];
            $tableValue = $request->input($table);
            $tableValue = is_array($tableValue) ? $tableValue : [];
            $value = $tableValue[$field] ?? null;
            if (!empty($item['required'])) {
                if ($this->isEmptyRequired($item, $value)) {
                    return $this->error('【' . ($item['title'] ?? $field) . '】参数必填');
                }
            }
            if ($verify_msg = $this->saveBeforeVerify($table, $field, $value)) {
                return $this->error('【' . ($item['title'] ?? $field) . '】' . $verify_msg);
            }
            // 未传值的字段（如链接、上传控件未选择文件）按空字符串写入，避免 NOT NULL 列写入 NULL 报错
            if (is_null($value) || $value === []) {
                $category = $item['category'] ?? '';
                if (in_array($category, ['imageUpload', 'imageUploadMultiple', 'file', 'checkbox', 'xmSelect'], true)) {
                    // 多值与上传控件未选择时传空数组，formatMultiValue 会转为 [] 或空字符串
                    $value = $category === 'checkbox' || $category === 'xmSelect' ? [] : '';
                } elseif ($category !== 'editor' && $category !== 'layDate') {
                    $value = '';
                }
            }
            $value = $this->formatMultiValue($item['category'] ?? '', $value);
            if (empty($models[$table])) {
                $models[$table] = [];
            }
            // 多值与上传类控件统一转字符串（空数组写空串、多图写 []），确保可直接绑定到 SQL
            $category = $item['category'] ?? '';
            if (is_array($value) && in_array($category, ['imageUploadMultiple', 'checkbox', 'xmSelect'], true)) {
                $value = json_encode(array_values($value), JSON_UNESCAPED_UNICODE);
            } elseif (is_array($value)) {
                $value = '';
            }
            $models[$table][$field] = $this->saveBeforeValueFormat($table, $field, $value);
        }
        DB::beginTransaction();
        try {
            $primary_table_id = 0;
            foreach ($model['table_config'] as $index => $item) {
                if (!empty($models[$item['table']])) {
                    if ($index == 0) {//主表
                        $primary_table_id = DB::table($item['table'])->insertGetId($models[$item['table']]);
                        if (!$primary_table_id) {
                            throw new \Exception('数据保存失败');
                        }
                    } else {
                        //判断是否开启同步IO
                        if (empty($item['synch_io'])) {
                            continue;
                        }
                        $data = $models[$item['table']];
                        $data[$item['field_1']] = $primary_table_id;
                        $result = DB::table($item['table'])->insert($data);
                        if ($result === false) {
                            throw new \Exception('数据保存失败');
                        }
                    }
                }
            }
            DB::commit();
            return $this->success($primary_table_id);
        } catch (\Exception $exception) {
            DB::rollBack();
            return $this->error($exception->getMessage());
        }
    }

    /**
     * 修改
     * @param Request $request
     * @return array
     * @throws \Exception
     */
    public function update(Request $request)
    {
        $model = $this->getModel();
        if (!$this->checkActionAuth('update', $model)) {
            return $this->error('无权访问');
        }
        if (!empty($model['table_config'][0]['is_month'])) {
            return self::error('分月表不支持增删改');
        }
        $primary_key = $request->input('primary_key');
        if (!$this->isValidKey($primary_key)) {
            return $this->error('主键不能为空');
        }
        $models = [];
        foreach ((array)$model['form_config'] as $item) {
            if (!empty($item['ban_edit'])) {
                continue;
            }
            if (!$this->checkFieldAuth($item)) {
                continue;
            }
            $table = $item['table'];
            $field = $item['field'];
            $tableValue = $request->input($table);
            $tableValue = is_array($tableValue) ? $tableValue : [];
            $value = $tableValue[$field] ?? null;
            if (!empty($item['required'])) {
                if ($this->isEmptyRequired($item, $value)) {
                    return $this->error('【' . ($item['title'] ?? $field) . '】参数必填');
                }
            }
            if ($verify_msg = $this->saveBeforeVerify($table, $field, $value)) {
                return $this->error('【' . ($item['title'] ?? $field) . '】' . $verify_msg);
            }
            // 未传值的字段（如链接、上传控件未选择文件）按空字符串写入，避免 NOT NULL 列写入 NULL 报错
            if (is_null($value) || $value === []) {
                $category = $item['category'] ?? '';
                if (in_array($category, ['imageUpload', 'imageUploadMultiple', 'file', 'checkbox', 'xmSelect'], true)) {
                    // 多值与上传控件未选择时传空数组，formatMultiValue 会转为 [] 或空字符串
                    $value = $category === 'checkbox' || $category === 'xmSelect' ? [] : '';
                } elseif ($category !== 'editor' && $category !== 'layDate') {
                    $value = '';
                }
            }
            $value = $this->formatMultiValue($item['category'] ?? '', $value);
            if (empty($models[$table])) {
                $models[$table] = [];
            }
            // 多值与上传类控件统一转字符串（空数组写空串、多图写 []），确保可直接绑定到 SQL
            $category = $item['category'] ?? '';
            if (is_array($value) && in_array($category, ['imageUploadMultiple', 'checkbox', 'xmSelect'], true)) {
                $value = json_encode(array_values($value), JSON_UNESCAPED_UNICODE);
            } elseif (is_array($value)) {
                $value = '';
            }
            $models[$table][$field] = $this->saveBeforeValueFormat($table, $field, $value);
        }
        DB::beginTransaction();
        try {
            $primary_field = '';
            foreach ($model['table_config'] as $index => $item) {
                if ($index == 0) {
                    $primary_field = $item['table'] . '.' . $item['primary_key'];
                }
                if (!empty($models[$item['table']])) {
                    if ($index == 0) {//主表
                        $result = DB::table($item['table'])->where($item['primary_key'], $primary_key)->update($models[$item['table']]);
                        if ($result === false) {
                            throw new \Exception('数据保存失败');
                        }
                    } else {
                        //判断是否开启同步IO
                        if (empty($item['synch_io'])) {
                            continue;
                        }
                        //子表记录不存在时插入，存在时更新
                        $data = $models[$item['table']];
                        $exists = DB::table($item['table'])->where($item['field_1'], $primary_key)->exists();
                        if ($exists) {
                            $result = DB::table($item['table'])->where($item['field_1'], $primary_key)->update($data);
                        } else {
                            $data[$item['field_1']] = $primary_key;
                            $result = DB::table($item['table'])->insert($data);
                        }
                        if ($result === false) {
                            throw new \Exception('数据保存失败');
                        }
                    }
                }
            }
            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            return $this->error($exception->getMessage());
        }
        $query = $this->query($model['table_config'], $model['cols_config']);
        $query->where($primary_field, $primary_key);
        $datum = $query->first();
        if (empty($datum)) {
            return $this->error('数据不存在');
        }
        $this->modelFormat($datum, $model);
        return $this->success($datum);
    }

    /**
     * 批量修改
     * @param Request $request
     * @return array
     * @throws \Exception
     */
    public function batchUpdate(Request $request)
    {
        $model = $this->getModel();
        if (!$this->checkActionAuth('batchUpdate', $model)) {
            return $this->error('无权访问');
        }
        if (!empty($model['table_config'][0]['is_month'])) {
            return self::error('分月表不支持增删改');
        }
        $ids = $request->input('ids');
        $ids = is_array($ids) ? $ids : explode(',', (string)$ids);
        $ids = array_values(array_filter($ids, function ($v) {
            return $this->isValidKey($v);
        }));
        if (empty($ids)) {
            return $this->error('请选择需要修改的数据');
        }
        $models = [];
        foreach ((array)$model['form_config'] as $item) {
            if (!empty($item['ban_edit'])) {
                continue;
            }
            if (!$this->checkFieldAuth($item)) {
                continue;
            }
            $table = $item['table'];
            $field = $item['field'];
            $tableValue = $request->input($table);
            $tableValue = is_array($tableValue) ? $tableValue : [];
            $value = $tableValue[$field] ?? null;
            if (!isset($value)) {
                continue;
            }
            if ($verify_msg = $this->saveBeforeVerify($table, $field, $value)) {
                return $this->error('【' . ($item['title'] ?? '') . '】' . $verify_msg);
            }
            // 未传值的字段（如链接、上传控件未选择文件）按空字符串写入，避免 NOT NULL 列写入 NULL 报错
            if (is_null($value) || $value === []) {
                $category = $item['category'] ?? '';
                if (in_array($category, ['imageUpload', 'imageUploadMultiple', 'file', 'checkbox', 'xmSelect'], true)) {
                    // 多值与上传控件未选择时传空数组，formatMultiValue 会转为 [] 或空字符串
                    $value = $category === 'checkbox' || $category === 'xmSelect' ? [] : '';
                } elseif ($category !== 'editor' && $category !== 'layDate') {
                    $value = '';
                }
            }
            $value = $this->formatMultiValue($item['category'] ?? '', $value);
            if (empty($models[$table])) {
                $models[$table] = [];
            }
            // 多值与上传类控件统一转字符串（空数组写空串、多图写 []），确保可直接绑定到 SQL
            $category = $item['category'] ?? '';
            if (is_array($value) && in_array($category, ['imageUploadMultiple', 'checkbox', 'xmSelect'], true)) {
                $value = json_encode(array_values($value), JSON_UNESCAPED_UNICODE);
            } elseif (is_array($value)) {
                $value = '';
            }
            $models[$table][$field] = $this->saveBeforeValueFormat($table, $field, $value);
        }
        if (empty($models)) {
            return self::error('请填写需要修改的数据');
        }
        DB::beginTransaction();
        try {
            foreach ($model['table_config'] as $index => $item) {
                if (!empty($models[$item['table']])) {
                    if ($index == 0) {//主表
                        $result = DB::table($item['table'])->whereIn($item['primary_key'], $ids)->update($models[$item['table']]);
                        if ($result === false) {
                            throw new \Exception('数据保存失败');
                        }
                    } else {
                        //判断是否开启同步IO
                        if (empty($item['synch_io'])) {
                            continue;
                        }
                        //对存在子表记录的进行更新
                        $result = DB::table($item['table'])->whereIn($item['field_1'], $ids)->update($models[$item['table']]);
                        if ($result === false) {
                            throw new \Exception('数据保存失败');
                        }
                        //对缺失子表记录且开启主子表联动的行进行插入（前面已过滤未开启同步IO的子表）
                        if (!empty($item['synch_io'])) {
                            $exist_ids = DB::table($item['table'])->whereIn($item['field_1'], $ids)->pluck($item['field_1'])->all();
                            $missing_ids = array_diff($ids, $exist_ids);
                            foreach ($missing_ids as $missing_id) {
                                $data = $models[$item['table']];
                                $data[$item['field_1']] = $missing_id;
                                $result = DB::table($item['table'])->insert($data);
                                if ($result === false) {
                                    throw new \Exception('数据保存失败');
                                }
                            }
                        }
                    }
                }
            }
            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            return $this->error($exception->getMessage());
        }
        return $this->success();
    }

    /**
     * 根据主键获取模型
     * @param $id
     * @return \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Query\Builder|object|null
     * @throws \Exception
     */
    protected function modelById($id)
    {
        $model = $this->getModel();
        $query = $this->query($model['table_config'], $model['cols_config']);
        $primary_table = $model['table_config'][0];
        $primaryTableName = $this->getPrimaryTableName($primary_table);
        $primary_field = $primaryTableName . '.' . $primary_table['primary_key'];
        $query->where($primary_field, $id);
        $datum = $query->first();
        if (!empty($datum)) {
            $this->modelFormat($datum, $model);
        }
        return $datum;
    }


    /**
     * 删除
     * @param Request $request
     * @return array
     * @throws \Exception
     */
    public function delete(Request $request)
    {
        $model_delete = config('admin')['model_delete'];
        if (empty($model_delete)) {
            return $this->error('已关闭模型删除数据功能');
        }
        $model = $this->getModel();
        if (!$this->checkActionAuth('delete', $model)) {
            return $this->error('无权访问');
        }
        if (!empty($model['table_config'][0]['is_month'])) {
            return self::error('分月表不支持增删改');
        }
        $primary_key = $request->input('primary_key');
        $primary_key = is_array($primary_key) ? $primary_key : explode(',', (string)$primary_key);
        $primary_key = array_values(array_filter($primary_key, function ($v) {
            return $this->isValidKey($v);
        }));
        if (empty($primary_key)) {
            return $this->error('请选择要删除的数据');
        }
        DB::beginTransaction();
        try {
            foreach ($model['table_config'] as $index => $item) {
                if ($index == 0) {//主表
                    $result = DB::table($item['table'])->whereIn($item['primary_key'], $primary_key)->delete();
                    if ($result === false) {
                        throw new \Exception('数据删除失败');
                    }
                } else {
                    //判断是否开启同步IO
                    if (empty($item['synch_io'])) {
                        continue;
                    }
                    $result = DB::table($item['table'])->whereIn($item['field_1'], $primary_key)->delete();
                    if ($result === false) {
                        throw new \Exception('数据删除失败');
                    }
                }
            }
            DB::commit();
            return $this->success();
        } catch (\Exception $exception) {
            DB::rollBack();
            return $this->error($exception->getMessage());
        }
    }

}

<?php

namespace lz\admin\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use lz\admin\Traits\ResTrait;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests, ResTrait;

    /**
     * 处理试图渲染
     * @param $view
     * @param array $data
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function view($view, $data = [])
    {
        // 视图命名空间形式（如 lzadmin::login.index）不能再前置斜杠，否则会破坏命名空间解析
        if (strpos($view, '::') === false) {
            $view = '/' . $view;
        }
        return view($view, $data);
    }

    /**
     * 分页查询数据格式化
     * @param $data
     */
    public function layerPaginateDataFormat(&$data)
    {
    }

    /**
     * @param $query
     * @return array
     */
    public function layerPaginate($query)
    {
        /*** @var $query \Illuminate\Database\Query\Builder ** */
        //限制每页条数，避免传入超大 limit 拖垮数据库
        $limit = max(1, min((int)request('limit', 20), 500));
        $result = $query->paginate($limit);
        $total = $result->total();
        $data = $result->items();
        $this->layerPaginateDataFormat($data);
        return ['code' => 0, 'count' => $total, 'data' => $data];
    }

}

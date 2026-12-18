<?php

namespace lz\admin\Controllers;


use lz\admin\Models\FunctionModel;
use lz\admin\Models\MenuModel;
use lz\admin\Services\FunctionService;
use Illuminate\Http\Request;

class SysFunctionController extends Controller
{

    public function getList(Request $request)
    {
        $menu_id = (int)$request->input('menu_id');
        $query = FunctionModel::query();
        $query->where('menu_id', $menu_id);
        return $this->layerPaginate($query);
    }

    public function editView(Request $request)
    {
        $id = $request->input('id', 0);
        $model = null;
        if (!empty($id)) {
            $model = FunctionModel::find($id);
            if (empty($model)) {
                return $this->error('权限不存在');
            }
            $model->route = implode("\n", (array)($model->route ?? []));
        }
        return $this->view('lzadmin::function.edit', compact('model'));
    }

    public function create(Request $request)
    {
        $menu_id = $request->input('menu_id');
        $title = is_string($request->input('title')) ? trim($request->input('title')) : '';
        if ($title === '') {
            return $this->error('请填写权限名称');
        }
        $route = $this->parseRoute($request->input('route'));
        $menuModel = MenuModel::find($menu_id);
        if (empty($menuModel)) {
            return $this->error('菜单已删除');
        }
        $menu_ids = array_map('intval', (array)($menuModel->parent_ids ?? []));
        array_unshift($menu_ids, (int)$menuModel->id);
        $model = new FunctionModel;
        $model->title = $title;
        $model->route = $route;
        $model->menu_id = (int)$menuModel->id;
        $model->menu_ids = array_values(array_unique($menu_ids));
        $result = $model->save();
        if ($result === false) {
            return $this->error();
        }
        FunctionService::refreshCache($model->id);
        return $this->success($model);
    }

    public function update(Request $request)
    {
        $id = $request->input('id');
        $title = is_string($request->input('title')) ? trim($request->input('title')) : '';
        if ($title === '') {
            return $this->error('请填写权限名称');
        }
        $route = $this->parseRoute($request->input('route'));
        $model = FunctionModel::find($id);
        if (empty($model)) {
            return $this->error('权限已删除');
        }
        $model->title = $title;
        $model->route = $route;
        $result = $model->update();
        if ($result === false) {
            return $this->error();
        }
        FunctionService::refreshCache($model->id);
        return $this->success($model);
    }

    public function delete(Request $request)
    {
        $menu_id = (int)$request->input('menu_id');
        $ids = $request->input('ids');
        $ids = is_array($ids) ? $ids : explode(',', (string)$ids);
        $idList = [];
        foreach ($ids as $id) {
            if (is_numeric($id) && (int)$id > 0) {
                $idList[] = (int)$id;
            }
        }
        $idList = array_values(array_unique($idList));
        if ($menu_id <= 0 || empty($idList)) {
            return $this->error('参数错误');
        }
        $result = FunctionModel::query()->where('menu_id', $menu_id)->whereIn('id', $idList)->delete();
        if ($result === false) {
            return $this->error();
        }
        FunctionService::deleteCache($menu_id, $idList);
        return $this->success();
    }

    /**
     * 解析路由文本（按行拆分、去空白、过滤空行）
     * @param mixed $route
     * @return array
     */
    private function parseRoute($route)
    {
        if (!is_string($route)) {
            return [];
        }
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $route));
        $result = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '') {
                $result[] = $line;
            }
        }
        return array_values(array_unique($result));
    }

}

<?php


namespace lz\admin\Controllers;



use lz\admin\Models\FunctionModel;
use lz\admin\Models\MenuModel;
use lz\admin\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SysMenuController extends Controller
{

    /**
     * 允许通过 update 接口修改的字段
     */
    const ALLOWED_UPDATE_FIELDS = ['title', 'route', 'icon', 'sort', 'is_hide'];

    /**
     * 菜单管理页面
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function indexView()
    {
        return $this->view('lzadmin::menu.index');
    }

    /**
     * 获取菜单列表
     * @return array
     */
    public function getList()
    {
        $data = MenuService::getAll();
        if (empty($data)) {
            return $this->error('暂无数据');
        }
        $data = customArrFormatTree($data, 0);
        return $this->success($data);
    }

    /**
     * 新增菜单页面
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function addView(Request $request)
    {
        $id = $request->input('id', 0);
        return $this->view('lzadmin::menu.edit', compact('id'));
    }

    /**
     * 创建菜单
     * @param Request $request
     * @return array
     */
    public function create(Request $request)
    {
        $parent_id = $request->input('parent_id');
        $title = $request->input('title');
        $icon = $request->input('icon');
        $route = $request->input('route');
        $sort = $request->input('sort');
        $is_hide = ($request->input('is_hide') === 'on' ? 1 : 0);
        $title = is_string($title) ? trim($title) : '';
        if ($title === '') {
            return $this->error('请填写菜单名称');
        }
        if (mb_strlen($title, 'UTF-8') > 50) {
            return $this->error('菜单名称长度不能超过50个字符');
        }
        $icon = is_string($icon) ? trim($icon) : '';
        if (mb_strlen($icon, 'UTF-8') > 50) {
            return $this->error('图标长度不能超过50个字符');
        }
        $route = is_string($route) ? trim($route) : '';
        if (mb_strlen($route, 'UTF-8') > 50) {
            return $this->error('路由长度不能超过50个字符');
        }
        $parent_ids = [];
        if ($parent_id !== null && $parent_id !== '' && (int)$parent_id !== 0) {
            $parent = MenuModel::query()->find((int)$parent_id);
            if (empty($parent)) {
                return $this->error('父级菜单不存在');
            }
            //parent_ids 为模型 cast 的数组，统一转 int 后拼接
            $parent_ids = array_map('intval', (array)($parent->parent_ids ?? []));
            array_unshift($parent_ids, (int)$parent->id);
            $parent_id = (int)$parent->id;
        } else {
            $parent_id = 0;
        }
        if (count($parent_ids) >= 3) {
            return $this->error('最多创建三级菜单');
        }
        $model = new MenuModel;
        $model->parent_id = $parent_id;
        $model->parent_ids = $parent_ids;
        $model->title = $title;
        $model->icon = is_string($icon) ? $icon : '';
        $model->route = is_string($route) ? $route : '';
        $model->sort = (int)$sort;
        $model->is_hide = $is_hide;
        $result = $model->save();
        if ($result === false) {
            return $this->error();
        }
        //更新缓存
        MenuService::refreshCache($model->id);
        return $this->success($model);
    }

    /**
     * 修改菜单
     * @param Request $request
     * @return array
     */
    public function update(Request $request)
    {
        $id = $request->input('id');
        $field = $request->input('field');
        $value = $request->input('value');
        //字段白名单，避免任意字段赋值
        if (!is_string($field) || !in_array($field, self::ALLOWED_UPDATE_FIELDS, true)) {
            return $this->error('不允许修改该字段');
        }
        $model = MenuModel::find($id);
        if (empty($model)) {
            return $this->error('菜单不存在');
        }
        //按字段类型校验取值
        switch ($field) {
            case 'title':
                $value = is_string($value) ? trim($value) : '';
                if ($value === '') {
                    return $this->error('菜单名称不能为空');
                }
                if (mb_strlen($value, 'UTF-8') > 50) {
                    return $this->error('菜单名称长度不能超过50个字符');
                }
                break;
            case 'sort':
                if (!is_numeric($value)) {
                    return $this->error('排序必须为数字');
                }
                $value = (int)$value;
                break;
            case 'is_hide':
                $value = (int)$value === 1 ? 1 : 0;
                break;
            case 'route':
            case 'icon':
                $value = is_string($value) ? trim($value) : '';
                if (mb_strlen($value, 'UTF-8') > 50) {
                    return $this->error(($field === 'route' ? '路由' : '图标') . '长度不能超过50个字符');
                }
                break;
        }
        $model->$field = $value;
        $result = $model->update();
        if ($result === false) {
            return $this->error();
        }
        //更新缓存（access_menu 依赖 route/is_hide/title）
        MenuService::refreshCache($id);
        return $this->success([
            'id' => $model->id,
            $field => $model->$field
        ]);
    }

    /**
     * 删除菜单
     * @param Request $request
     * @return array
     */
    public function delete(Request $request)
    {
        $id = (int)$request->input('id');
        if ($id <= 0) {
            return $this->error('参数错误');
        }
        $menu = MenuModel::query()->find($id);
        if (empty($menu)) {
            return $this->error('菜单不存在');
        }
        //检查该菜单下是否有子菜单
        $checkHasChild = MenuModel::query()->where('parent_id', $id)->exists();
        if ($checkHasChild) {
            return $this->error('请先删除子菜单');
        }
        DB::beginTransaction();
        try {
            //删除菜单
            MenuModel::query()->where('id', $id)->delete();
            //删除权限
            FunctionModel::query()->where('menu_id', $id)->delete();
            DB::commit();
            //清除缓存（同时刷新可访问菜单缓存）
            MenuService::deleteCache($id);
            MenuService::refreshCache();
            return $this->success();
        } catch (\Throwable $exception) {
            DB::rollBack();
            report($exception);
            return $this->error('操作失败，请稍后重试');
        }
    }
}

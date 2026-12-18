<?php


namespace lz\admin\Services;


use lz\admin\Models\UserModel;
use lz\admin\Traits\ResTrait;

class UserService
{

    use ResTrait;


    /**
     * 检查是否是超管
     * @return bool
     */
    public static function isSuperUser()
    {
        $user_id = session('user_id');
        return $user_id !== null && $user_id !== '' && (int)$user_id === 0;
    }

    /**
     * 加密密码
     * @param $password
     * @return string
     */
    public static function passwordEncryption($password)
    {
        return md5(md5($password) . $password);
    }

    /**
     * 刷新用户角色缓存
     * @param $user_id
     * @return bool
     */
    public static function refreshCache($user_id = null)
    {
        $key = CacheKeyService::SYS_USER;
        $query = UserModel::query()->select([
            'id',
            'account',
            'nickname',
            'role_id',
            'is_disable'
        ]);
        if (!empty($user_id)) {
            $record = $query->where('id', $user_id)->first();
            if (empty($record)) {
                RedisService::hdel($key, $user_id);
                return true;
            }
            $data = $record->toArray();
            RedisService::hset($key, $user_id, $data);
        } else {
            $data = $query->get()->toArray();
            RedisService::del($key);
            foreach ($data as $datum) {
                RedisService::hset($key, $datum['id'], $datum);
            }
        }
        return true;
    }

    /**
     * 获取用户信息（缓存未命中时回源）
     * @param $user_id
     * @return mixed
     */
    public static function getUserInfoById($user_id)
    {
        if ($user_id === null || $user_id === '' || (int)$user_id === 0) {
            return null;
        }
        $key = CacheKeyService::SYS_USER;
        $data = RedisService::hget($key, $user_id);
        if (empty($data)) {
            //缓存未命中，回源刷新单个用户后重试
            self::refreshCache($user_id);
            $data = RedisService::hget($key, $user_id);
        }
        return $data;
    }

    /**
     * 删除缓存
     * @param $user_ids
     * @return bool
     */
    public static function deleteCache($user_ids)
    {
        $key = CacheKeyService::SYS_USER;
        foreach ((array)$user_ids as $user_id) {
            RedisService::hdel($key, $user_id);
        }
        return true;
    }

    /**
     * 判断用户是否被禁用
     * @param $user_id
     * @return bool
     */
    public static function isDisable($user_id)
    {
        $user = self::getUserInfoById($user_id);
        //用户不存在或已删除时按禁用处理
        if (empty($user)) {
            return true;
        }
        return !empty($user['is_disable']);
    }

    /**
     * 获取登录用户拥有的权限ID
     * @return array
     */
    public static function getLoginUserFunctionIds()
    {
        $user_id = session('user_id');
        $user = self::getUserInfoById($user_id);
        if (empty($user)) {
            return [];
        }
        $role = RoleService::getRoleById($user['role_id'] ?? null);
        if (empty($role)) {
            return [];
        }
        return array_values(array_unique(array_map('intval', (array)($role['function_ids'] ?? []))));
    }

    /**
     * 获取登录用户拥有的菜单ID
     * @return array
     */
    public static function getLoginUserMenuIds()
    {
        if (self::isSuperUser()) {
            return array_map('intval', RedisService::hKeys(CacheKeyService::SYS_MENU));
        }
        $menu_ids = [];
        $function_ids = self::getLoginUserFunctionIds();
        foreach ($function_ids as $function_id) {
            $function = FunctionService::getFunctionById($function_id);
            if (!empty($function)) {
                $menu_ids = array_merge($menu_ids, array_map('intval', (array)($function['menu_ids'] ?? [])));
            }
        }
        return array_values(array_unique($menu_ids));
    }

    /**
     * 获取登录用户拥有的路由
     * @return array
     */
    public static function getLoginUserRoutes()
    {
        $function_ids = self::getLoginUserFunctionIds();
        if (empty($function_ids)) {
            return [];
        }
        //一次性取出所有权限，避免 N+1
        $functions = RedisService::hgetAll(CacheKeyService::SYS_FUNCTION);
        $routes = [];
        foreach ($function_ids as $function_id) {
            $function = $functions[$function_id] ?? null;
            if (empty($function)) {
                $function = FunctionService::getFunctionById($function_id);
            }
            if (!empty($function)) {
                $routes = array_merge($routes, (array)($function['route'] ?? []));
            }
        }
        return array_values(array_unique(array_filter($routes, function ($v) {
            return is_string($v) && $v !== '';
        })));
    }

    /**
     * 判断当前用户是否有权限
     * @param $function_id
     * @return bool
     */
    public static function loginUserHasFunction($function_id)
    {
        if (self::isSuperUser()) {
            return true;
        }
        //池 key 带上当前用户，避免同进程内切换身份（如队列、测试、Octane）读到上一个用户的权限
        $user_id = session('user_id');
        $function_ids = StaticDataService::getData('login-user-function:' . $user_id, function () {
            return self::getLoginUserFunctionIds();
        });
        if (empty($function_ids)) {
            return false;
        }
        return in_array((int)$function_id, array_map('intval', (array)$function_ids), true);
    }

}

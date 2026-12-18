<?php


namespace lz\admin\Services;


use lz\admin\Models\FunctionModel;
use lz\admin\Traits\ResTrait;

class FunctionService
{

    use ResTrait;

    /**
     * 刷新缓存
     * @param $function_id
     * @return bool
     */
    public static function refreshCache($function_id = null)
    {
        //刷新权限
        $key = CacheKeyService::SYS_FUNCTION;
        $query = FunctionModel::query()->select([
            'id',
            'title',
            'route',
            'menu_id',
            'menu_ids'
        ]);
        if (!empty($function_id)) {
            $datum = $query->where('id', $function_id)->first();
            if ($datum === null) {
                //权限已不存在，清除残留缓存
                RedisService::hdel($key, $function_id);
                return true;
            }
            $data = $datum->toArray();
            //刷新菜单权限
            $menu_func_key = CacheKeyService::SYS_MENU_FUNCTION . $data['menu_id'];
            RedisService::hset($menu_func_key, $data['id'], $data);
            //刷新权限
            RedisService::hset($key, $data['id'], $data);
        } else {
            $data = $query->get()->toArray();
            RedisService::del($key);
            //使用 SCAN 分批清理旧的菜单权限缓存，避免 KEYS 阻塞 Redis
            $menu_func_keys = RedisService::scanKeys(CacheKeyService::SYS_MENU_FUNCTION . '*');
            foreach ($menu_func_keys as $menu_func_key) {
                if (!is_string($menu_func_key) || $menu_func_key === '') {
                    continue;
                }
                RedisService::del($menu_func_key);
            }
            foreach ($data as $datum) {
                //刷新菜单权限
                $menu_func_key = CacheKeyService::SYS_MENU_FUNCTION . $datum['menu_id'];
                RedisService::hset($menu_func_key, $datum['id'], $datum);
                //刷新权限
                RedisService::hset($key, $datum['id'], $datum);
            }
        }
        return true;
    }

    /**
     * 删除缓存
     * @param $menu_id
     * @param $function_ids
     * @return bool
     */
    public static function deleteCache($menu_id, $function_ids = [])
    {
        $menu_func_key = CacheKeyService::SYS_MENU_FUNCTION . $menu_id;
        if (empty($function_ids)) {
            $function_ids = RedisService::hKeys($menu_func_key);
        }
        $key = CacheKeyService::SYS_FUNCTION;
        foreach ((array)$function_ids as $function_id) {
            if ($function_id === null || $function_id === '') {
                continue;
            }
            RedisService::hdel($menu_func_key, $function_id);
            RedisService::hdel($key, $function_id);
        }
        return true;
    }

    /**
     * 获取菜单权限
     * @param $menu_id
     * @return array
     */
    public static function getFunctionsByMenuId($menu_id)
    {
        $key = CacheKeyService::SYS_MENU_FUNCTION . $menu_id;
        $data = RedisService::hgetAll($key);
        if (!is_array($data) || empty($data)) {
            return [];
        }
        return array_filter($data, function ($item) {
            return is_array($item) && isset($item['id'], $item['title']);
        });
    }

    /**
     * 获取权限缓存
     * @param $function_id
     * @return mixed
     */
    public static function getFunctionById($function_id)
    {
        $key = CacheKeyService::SYS_FUNCTION;
        $function = RedisService::hget($key, $function_id);
        if ($function !== null) {
            return $function;
        }
        if ($function_id === null || $function_id === '') {
            return null;
        }
        self::refreshCache($function_id);
        return RedisService::hget($key, $function_id);
    }
}

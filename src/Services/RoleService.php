<?php


namespace lz\admin\Services;


use lz\admin\Models\RoleModel;
use lz\admin\Traits\ResTrait;

class RoleService
{

    use ResTrait;

    /**
     * 刷新缓存
     * @param $id
     * @return bool
     */
    public static function refreshCache($id = null)
    {
        $key = CacheKeyService::SYS_ROLE;
        $query = RoleModel::query();
        $query->select([
            'id',
            'role_name',
            'function_ids'
        ]);
        if (!empty($id)) {
            $query->where('id', $id);
            $datum = $query->first();
            if ($datum === null) {
                //角色已不存在，清除残留缓存
                RedisService::hdel($key, $id);
                return true;
            }
            RedisService::hset($key, $id, $datum->toArray());
        } else {
            RedisService::del($key);
            $data = $query->get()->toArray();
            foreach ($data as $datum) {
                RedisService::hset($key, $datum['id'], $datum);
            }
        }
        return true;
    }

    /**
     * 删除缓存
     * @param $role_ids
     * @return bool
     */
    public static function deleteCache($role_ids)
    {
        foreach ((array)$role_ids as $id) {
            if ($id === null || $id === '') {
                continue;
            }
            RedisService::hdel(CacheKeyService::SYS_ROLE, $id);
        }
        return true;
    }

    /**
     * 获取缓存
     * @param $role_id
     * @return mixed
     */
    public static function getRoleById($role_id)
    {
        $key = CacheKeyService::SYS_ROLE;
        $role = RedisService::hget($key, $role_id);
        if ($role !== null) {
            return $role;
        }
        //缓存未命中，回源刷新一次后重试
        if ($role_id === null || $role_id === '') {
            return null;
        }
        self::refreshCache($role_id);
        return RedisService::hget($key, $role_id);
    }


    /**
     * 获取角色选项
     * @return array
     */
    public static function getRoleOption()
    {
        $key = CacheKeyService::SYS_ROLE;
        $roles = RedisService::hgetAll($key);
        $data = [];
        foreach ((array)$roles as $role) {
            if (!is_array($role)) {
                continue;
            }
            $data[] = [
                'value' => (int)($role['id'] ?? 0),
                'title' => $role['role_name'] ?? ''
            ];
        }
        return $data;
    }

}

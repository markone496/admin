<?php


namespace lz\admin\Services;


use lz\admin\Models\OptionModel;
use lz\admin\Traits\ResTrait;

class OptionService
{

    use ResTrait;

    /**
     * 刷新缓存
     * @param $id
     * @return bool
     */
    public static function refreshCache($id = null)
    {
        $key = CacheKeyService::SYS_OPTION;
        $query = OptionModel::query();
        $query->select([
            'id as value',
            'title',
            'option_config',
            'action'
        ]);
        if (!empty($id)) {
            $query->where('id', $id);
            $datum = $query->first();
            if ($datum === null) {
                //选项已不存在，清除残留缓存
                RedisService::hdel($key, $id);
                return true;
            }
            RedisService::hset($key, $id, $datum->toArray());
        } else {
            RedisService::del($key);
            $data = $query->get()->toArray();
            foreach ($data as $datum) {
                RedisService::hset($key, $datum['value'], $datum);
            }
        }
        return true;
    }

    /**
     * 删除缓存
     * @param $id
     * @return bool
     */
    public static function deleteCache($id)
    {
        $key = CacheKeyService::SYS_OPTION;
        RedisService::hdel($key, $id);
        return true;
    }

    /**
     * 获取所有选项
     * @return array
     */
    public static function all()
    {
        $key = CacheKeyService::SYS_OPTION;
        return RedisService::hgetAll($key);
    }

    /**
     * 解析并校验动态选项的 action（仅允许 lz\admin\Services 命名空间下的 public static 方法）
     * @param string $action
     * @return array|null [className, method]
     */
    public static function parseAction($action)
    {
        if (!is_string($action) || $action === '') {
            return null;
        }
        $parts = explode('@', $action, 2);
        if (count($parts) !== 2) {
            return null;
        }
        list($className, $method) = $parts;
        $className = ltrim($className, '\\');
        if ($className === '' || $method === '') {
            return null;
        }
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_\\\\]*$/', $className) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $method)) {
            return null;
        }
        //仅允许本包 Services 命名空间下的类，防止调用任意类方法
        if (strpos($className, 'lz\\admin\\Services\\') !== 0) {
            return null;
        }
        if (strpos($method, '__') === 0) {
            return null;
        }
        if (!class_exists($className)) {
            return null;
        }
        if (!method_exists($className, $method)) {
            return null;
        }
        try {
            $reflection = new \ReflectionMethod($className, $method);
        } catch (\Throwable $exception) {
            return null;
        }
        if (!$reflection->isPublic() || !$reflection->isStatic()) {
            return null;
        }
        return [$className, $method];
    }

    /**
     * 获取单个
     * @param $id
     * @return mixed
     */
    public static function getOptionById($id)
    {
        $key = CacheKeyService::SYS_OPTION;
        $data = RedisService::hget($key, $id);
        if (empty($data) || !is_array($data)) {
            return [];
        }
        if (!empty($data['action'])) {
            $parsed = self::parseAction($data['action']);
            if ($parsed === null) {
                return [];
            }
            $data = StaticDataService::getData('get-option-' . $id, function () use ($parsed) {
                try {
                    return call_user_func($parsed);
                } catch (\Throwable $exception) {
                    return null;
                }
            });
            return $data;
        }
        $config = isset($data['option_config']) && is_array($data['option_config']) ? $data['option_config'] : [];
        $config = array_filter($config, 'is_array');
        return array_column($config, null, 'value');
    }

}

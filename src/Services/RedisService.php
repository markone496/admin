<?php


namespace lz\admin\Services;


use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use lz\admin\Traits\ResTrait;

class RedisService
{

    use ResTrait;

    public static function del($key)
    {
        return Redis::del($key);
    }

    public static function keys($key)
    {
        return Redis::keys($key);
    }

    /**
     * 使用 SCAN 游标分批获取匹配的 key，避免 KEYS 阻塞 Redis
     * 返回的 key 已去掉连接配置的 prefix，可直接用于 del 等命令
     * @param string $pattern
     * @param int $count 每次 SCAN 的提示批量
     * @return array
     */
    public static function scanKeys($pattern, $count = 200)
    {
        $prefix = (string)config('database.redis.options.prefix', '');
        // Laravel 的 Redis 连接会对传入的命令 key 自动加 prefix
        $fullPattern = $pattern;
        if ($prefix !== '' && strpos($pattern, $prefix) !== 0) {
            $fullPattern = $prefix . $pattern;
        }
        $cursor = 0;
        $count = max(1, (int)$count);
        $keys = [];
        do {
            $result = Redis::scan($cursor, ['match' => $fullPattern, 'count' => $count]);
            if (!is_array($result)) {
                break;
            }
            $batch = isset($result[1]) ? $result[1] : [];
            if (!is_array($batch)) {
                break;
            }
            foreach ($batch as $key) {
                if (!is_string($key)) {
                    continue;
                }
                $key = $prefix !== '' && strpos($key, $prefix) === 0
                    ? substr($key, strlen($prefix))
                    : $key;
                $keys[$key] = $key;
            }
            if ($cursor === 0 || $cursor === '0') {
                break;
            }
        } while (true);
        return array_values($keys);
    }

    /**
     * 写入缓存（带过期时间时原子写入）
     * @param string $key
     * @param mixed $value
     * @param int $expire 过期秒数，0 为永不过期
     * @return bool
     */
    public static function set($key, $value, $expire = 0)
    {
        $value = serialize($value);
        $expire = (int)$expire;
        if ($expire > 0) {
            return (bool)Redis::set($key, $value, 'EX', $expire);
        }
        return (bool)Redis::set($key, $value);
    }

    /**
     * 读取缓存
     * @param string $key
     * @return mixed|null
     */
    public static function get($key)
    {
        $value = Redis::get($key);
        if ($value === null || $value === false) {
            return null;
        }
        return self::unserialize($value);
    }

    public static function hset($key, $index, $value)
    {
        $value = serialize($value);
        return Redis::hset($key, $index, $value);
    }

    public static function hget($key, $index)
    {
        $value = Redis::hget($key, $index);
        if ($value === null || $value === false) {
            return null;
        }
        return self::unserialize($value);
    }

    public static function hKeys($key)
    {
        $value = Redis::hKeys($key);
        return (array)$value;
    }

    public static function hgetAll($key)
    {
        $value = Redis::hgetall($key);
        if (!is_array($value)) {
            return [];
        }
        foreach ($value as &$item) {
            $item = self::unserialize($item);
        }
        unset($item);
        return (array)$value;
    }

    public static function hdel($key, $index)
    {
        return Redis::hdel($key, $index);
    }

    /**
     * 安全反序列化：禁止实例化对象，防止对象注入
     * @param mixed $value
     * @return mixed
     */
    public static function unserialize($value)
    {
        if (!is_string($value)) {
            return $value;
        }
        $result = @unserialize($value, ['allowed_classes' => false]);
        if ($result === false && $value !== 'b:0;') {
            return null;
        }
        return $result;
    }

    /**
     * 事件锁
     * @param string $lockKey
     * @param callable $callback
     * @param int $ttl 锁过期秒数
     * @return mixed
     */
    public static function lock($lockKey, $callback, $ttl = 10)
    {
        try {
            $token = bin2hex(random_bytes(16));
        } catch (\Throwable $e) {
            $token = uniqid('', true);
        }
        $ttl = max(1, (int)$ttl);
        if (!Redis::set($lockKey, $token, 'EX', $ttl, 'NX')) {
            return self::error('操作频繁');
        }
        $releaseScript = "if redis.call('get', KEYS[1]) == ARGV[1] then return redis.call('del', KEYS[1]) else return 0 end";
        try {
            //处理任务
            $result = $callback();
            //释放锁（仅释放自己持有的锁）
            Redis::eval($releaseScript, 1, $lockKey, $token);
            //返回结果
            return $result;
        } catch (\Throwable $exception) {
            //释放锁
            try {
                Redis::eval($releaseScript, 1, $lockKey, $token);
            } catch (\Throwable $e) {
                Log::error('lzadmin lock release failed: ' . $e->getMessage());
            }
            //记录日志，不向调用方泄漏原始异常信息
            report($exception);
            return self::error('操作失败，请稍后重试');
        }
    }

    public static function zAdd($key, $score, $value)
    {
        return Redis::zAdd($key, $score, $value);
    }

    public static function zPopMin($key)
    {
        return Redis::zPopMin($key);
    }

}

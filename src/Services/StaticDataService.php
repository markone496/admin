<?php


namespace lz\admin\Services;


use lz\admin\Traits\ResTrait;

class StaticDataService
{

    use ResTrait;

    /**
     * 容器绑定键名（Laravel 中以 scoped 方式注册，每个请求/队列任务独立实例）
     */
    const POOL_BINDING = self::class;

    /**
     * 当前实例的数据池
     * @var array
     */
    private $pool = [];

    /**
     * 获取当前作用域内的服务实例
     * 通过容器 scoped 生命周期保证每个 HTTP 请求 / 队列任务拥有独立实例，不会跨请求污染
     * @return self
     */
    private static function instance()
    {
        if (function_exists('app') && app()->bound('request')) {
            if (!app()->bound(self::POOL_BINDING)) {
                app()->scoped(self::POOL_BINDING, function () {
                    return new self();
                });
            }
            $instance = app(self::POOL_BINDING);
            if ($instance instanceof self) {
                return $instance;
            }
        }
        static $fallback = null;
        if ($fallback === null) {
            $fallback = new self();
        }
        return $fallback;
    }

    /**
     * 获取静态数据
     * @param string $dsn 数据源名称
     * @param callable $setDataFunc 若未获取到静态数据，则调用此callback获取实时数据并写入到静态数据池
     * @return mixed
     */
    public static function getData($dsn, callable $setDataFunc = null)
    {
        $instance = self::instance();
        if (!array_key_exists($dsn, $instance->pool) || $instance->pool[$dsn] === null) {
            if (!isset($setDataFunc)) {
                return null;
            }
            $value = $setDataFunc();
            $instance->pool[$dsn] = $value;
            return $value;
        }
        return $instance->pool[$dsn];
    }

    /**
     * 设置静态数据
     * @param string $dsn 数据源名称
     * @param mixed $data 要设置的静态数据，也可以是callable
     * @return mixed
     */
    public static function setData($dsn, $data)
    {
        if (!isset($data)) {
            return null;
        }
        if (is_callable($data)) {
            $data = $data();
        }
        $instance = self::instance();
        $instance->pool[$dsn] = $data;
        return $data;
    }

    /**
     * 清空当前作用域的数据池
     */
    public static function clear()
    {
        $instance = self::instance();
        $instance->pool = [];
    }
}

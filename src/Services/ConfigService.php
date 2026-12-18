<?php


namespace lz\admin\Services;


use Illuminate\Support\Facades\DB;
use lz\admin\Models\ConfigModel;
use lz\admin\Traits\ResTrait;

class ConfigService
{

    use ResTrait;

    /**
     * 刷新缓存
     * @param $index_key
     * @return bool
     */
    public static function refreshCache($index_key = null)
    {
        $key = CacheKeyService::SYS_CONFIG;
        $query = ConfigModel::query();
        $query->select([
            'id',
            'index_key',
            'data'
        ]);
        if ($index_key) {
            $query->where('index_key', $index_key);
            $datum = $query->first();
            if ($datum === null) {
                //配置已不存在，清除残留缓存
                RedisService::hdel($key, $index_key);
                return true;
            }
            $data = $datum->toArray();
            RedisService::hset($key, $index_key, $data['data']);
        } else {
            RedisService::del($key);
            $data = $query->get()->toArray();
            foreach ($data as $datum) {
                RedisService::hset($key, $datum['index_key'], $datum['data']);
            }
        }
        return true;
    }

    /**
     * 获取配置
     * @param $index_key
     * @return mixed
     */
    public static function getDataByIndexKey($index_key)
    {
        $key = CacheKeyService::SYS_CONFIG;
        $data = RedisService::hget($key, $index_key);
        if ($data !== null && $data !== '') {
            return $data;
        }
        $query = ConfigModel::query();
        $query->select([
            'id',
            'index_key',
            'data'
        ]);
        $query->where('index_key', $index_key);
        $datum = $query->first();
        if ($datum === null) {
            //配置不存在时不写入缓存，避免缓存脏数据
            return null;
        }
        $data = $datum->toArray();
        RedisService::hset($key, $index_key, $data['data']);
        return $data['data'];
    }

    /**
     * 表缓存和表字段缓存
     */
    public static function tableRefreshCache()
    {
        $database = DB::connection()->getDatabaseName();
        $tables = DB::select('SELECT TABLE_NAME, TABLE_COMMENT
                      FROM information_schema.tables
                      WHERE table_schema = ?', [$database]);
        $tablesArray = [];
        foreach ($tables as $table) {
            $tablesArray[] = [
                'table_name' => $table->TABLE_NAME,
                'table_comment' => $table->TABLE_COMMENT
            ];
        }
        //存入缓存
        $key = CacheKeyService::SYS_TABLE;
        RedisService::set($key, $tablesArray);

        //一次性查询所有表字段，按表分组，避免逐表查询造成 N+1
        $fieldKey = CacheKeyService::SYS_TABLE_FIELD;
        RedisService::del($fieldKey);
        if (!empty($tablesArray)) {
            $columns = DB::select('SELECT TABLE_NAME, COLUMN_NAME, COLUMN_COMMENT
                       FROM information_schema.columns
                       WHERE table_schema = ?
                       ORDER BY TABLE_NAME ASC, ordinal_position ASC', [$database]);
            $grouped = [];
            foreach ($columns as $column) {
                $grouped[$column->TABLE_NAME][] = [
                    'column_name' => $column->COLUMN_NAME,
                    'column_comment' => $column->COLUMN_COMMENT
                ];
            }
            foreach ($tablesArray as $item) {
                $tableName = $item['table_name'];
                $columnsArray = isset($grouped[$tableName]) ? $grouped[$tableName] : [];
                RedisService::hset($fieldKey, $tableName, $columnsArray);
            }
        }
    }
}

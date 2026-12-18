<?php


namespace lz\admin\Controllers;



use lz\admin\Services\RedisService;
use lz\admin\Services\CacheKeyService;
use Illuminate\Http\Request;

class SysTableController extends Controller
{

    public function indexView()
    {
        $key = CacheKeyService::SYS_TABLE;
        $data = RedisService::get($key);
        if (!is_array($data)) {
            $data = [];
        }
        return $this->view('lzadmin::table.index', compact('data'));
    }

    public function infoView(Request $request)
    {
        $table = $request->input('table');
        $table = json_decode($table, true);
        if (!is_array($table)) {
            $table = [];
        }
        $key = CacheKeyService::SYS_TABLE_FIELD;
        $data = [];
        foreach ($table as $item) {
            if (!is_string($item) && !is_numeric($item)) {
                continue;
            }
            $item = (string)$item;
            $fields = RedisService::hget($key, $item);
            $data[] = [
                'table_name' => $item,
                'fields' => is_array($fields) ? $fields : []
            ];
        }
        return $this->view('lzadmin::table.info', compact('data'));
    }
}

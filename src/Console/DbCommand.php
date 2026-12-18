<?php

namespace lz\admin\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


class DbCommand extends Command
{

    protected $signature = 'lzadmin:db {--force : 强制删除已存在的系统表并重新导入}';
    protected $description = '执行后台系统数据导入';

    public function handle()
    {
        $table_names = [
            'sys_config', 'sys_function', 'sys_log', 'sys_menu', 'sys_model', 'sys_option', 'sys_role', 'sys_user'
        ];
        $existTables = [];
        foreach ($table_names as $table_name) {
            if (Schema::hasTable($table_name)) {
                $existTables[] = $table_name;
            }
        }
        if (!empty($existTables)) {
            if (!$this->option('force')) {
                $this->error('以下系统表已存在，请先手动删除，或使用 --force 参数强制删除后重新导入：' . implode(', ', $existTables));
                return 1;
            }
            $this->warn('将通过 --force 删除以下已存在的系统表：' . implode(', ', $existTables));
            $this->warn('该操作不可恢复，请确认已做好数据备份。');
            if (!$this->confirm('确认删除上述系统表并重新导入？', false)) {
                $this->error('已取消操作');
                return 1;
            }
            Schema::disableForeignKeyConstraints();
            foreach ($existTables as $table_name) {
                Schema::dropIfExists($table_name);
            }
            Schema::enableForeignKeyConstraints();
        }
        $path = __DIR__ . '/../admin.sql';
        if (!file_exists($path)) {
            $this->error('sql文件不存在');
            return 1;
        }
        $sql = file_get_contents($path);
        try {
            DB::unprepared($sql);
            $this->info('导入成功');
            return 0;
        } catch (\Throwable $e) {
            report($e);
            $this->error('导入失败：' . $e->getMessage());
            return 1;
        }
    }
}

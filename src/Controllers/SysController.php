<?php

namespace lz\admin\Controllers;


use lz\admin\Services\CacheKeyService;
use lz\admin\Services\RedisService;
use lz\admin\Services\ConfigService;
use lz\admin\Services\FunctionService;
use lz\admin\Services\MenuService;
use lz\admin\Services\ModelService;
use lz\admin\Services\OptionService;
use lz\admin\Services\RoleService;
use lz\admin\Services\UserService;
use Illuminate\Http\Request;

class SysController extends Controller
{

    public function refreshCache()
    {
        ConfigService::refreshCache();
        MenuService::refreshCache();
        FunctionService::refreshCache();
        RoleService::refreshCache();
        UserService::refreshCache();
        ModelService::refreshCache();
        OptionService::refreshCache();
        ConfigService::tableRefreshCache();
        return '更新成功';
    }


    /**
     * 加载图标选择页
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function iconView()
    {
        return $this->view('lzadmin::sys.icon');
    }

    /**
     * 阿里云OSS配置
     * @param Request $request
     * @return array
     */
    public function getOssConfig(Request $request)
    {
        $config = config('admin')['upload'];
        $connection = $config['default'] ?? '';
        $ali_config = $config['connections'][$connection] ?? null;
        if (empty($ali_config)) {
            return $this->error('上传配置不存在');
        }
        //校验扩展名白名单
        $ext = strtolower(trim((string)$request->input('ext', '')));
        $ext = preg_replace('/[^a-z0-9]/', '', $ext);
        $allow_ext = array_merge((array)($config['image_ext'] ?? []), (array)($config['file_ext'] ?? []));
        if ($ext === '' || !in_array($ext, $allow_ext, true)) {
            return $this->error('不支持的文件类型');
        }
        $max_size = (int)($config['max_size'] ?? 20 * 1024 * 1024);
        if ($max_size <= 0) {
            $max_size = 20 * 1024 * 1024;
        }
        $accessKeyId = (string)($ali_config['OSS_ACCESS_KEY_ID'] ?? '');
        $accessKeySecret = (string)($ali_config['OSS_ACCESS_KEY_SECRET'] ?? '');
        if ($accessKeyId === '' || $accessKeySecret === '') {
            return $this->error('上传配置不完整');
        }
        $key = CacheKeyService::SYS_UPLOAD_SIGN . ':' . $max_size;
        $sign = RedisService::get($key);
        $dir = trim((string)($ali_config['OSS_DIR'] ?? ''), '/');
        $dir = $dir === '' ? '' : $dir . '/';
        if (empty($sign)) {
            //设置过期时间
            $expire = max(60, (int)($config['sign_expire'] ?? 3000));
            $expiration = $this->get_iso8601(time() + $expire);
            $conditions = [];
            //限制上传文件大小
            $conditions[] = ['content-length-range', 0, $max_size];
            if ($dir !== '') {
                $conditions[] = ['starts-with', '$key', $dir];
            }
            $arr = [
                'expiration' => $expiration,
                'conditions' => $conditions
            ];
            $policy = json_encode($arr);
            $base64_policy = base64_encode($policy);
            $signature = base64_encode(hash_hmac('sha1', $base64_policy, $accessKeySecret, true));
            $sign = [
                'host' => $ali_config['OSS_HOST'] ?? '',
                'cdn_host' => $ali_config['OSS_CDN'] ?? '',
                'accessKeyId' => $accessKeyId,
                'policy' => $base64_policy,
                'signature' => $signature,
            ];
            RedisService::set($key, $sign, $expire - 20);
        }
        //组装文件名：目录 + 日期 + 随机串 + 扩展名，避免文件名可预测
        try {
            $random = bin2hex(random_bytes(16));
        } catch (\Throwable $e) {
            $random = md5(uniqid('', true));
        }
        $sign['filename'] = $dir . date('Ymd') . '/' . $random . '.' . $ext;
        $sign['max_size'] = $max_size;
        return $this->success($sign);
    }

    private function get_iso8601($time)
    {
        return gmdate('Y-m-d\TH:i:s\Z', (int)$time);
    }


}

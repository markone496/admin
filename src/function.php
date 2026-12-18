<?php

/**
 * 静态资源加载
 * 统一根据 config('admin.asset_path') 拼接资源前缀，资产路径相对于 public 目录
 * @param string $path 资源相对路径（如 layuiadmin/layui/css/layui.css）
 * @param bool $version 是否附加版本号
 */
if (!function_exists('customAsset')) {
    function customAsset($path, $version = true)
    {
        $assetPath = trim((string)config('admin.asset_path', 'assets'), '/');
        $path = ltrim((string)$path, '/');
        // 调用方传入目录（以 / 结尾，如 layui.config 的 base）时需要保留末尾斜杠
        $trailingSlash = $path !== '' && substr($path, -1) === '/';
        $fullPath = $assetPath === '' ? $path : $assetPath . '/' . $path;
        $url = asset($fullPath, request()->isSecure());
        if ($trailingSlash) {
            $url = rtrim($url, '/') . '/';
        }
        if ($version) {
            $url .= '?v=' . config('admin.asset_version', '');
        }
        return $url;
    }
}

/**
 * 递归获取树形结构
 */
if (!function_exists('customArrFormatTree')) {
    function customArrFormatTree(array $data, $parentId = 0, $pid_key = 'parent_id', $child_key = 'children', callable $call = null)
    {
        $tree = [];
        foreach ($data as $v) {
            if ((int)$v[$pid_key] === (int)$parentId) {
                $v[$child_key] = customArrFormatTree($data, $v['id'], $pid_key, $child_key, $call);
                if ($call !== null) {
                    $result = $call($v);
                    // 回调通过返回值改写节点（返回 null/void 时保持原节点不变）
                    if ($result !== null) {
                        $v = $result;
                    }
                }
                $tree[] = $v;
            }
        }
        return $tree;
    }
}

/**
 * 解密
 */
if (!function_exists('customDecrypt')) {
    function customDecrypt($str)
    {
        if (!is_string($str) || $str === '') {
            return false;
        }
        // 密钥key要和前端一致,前端文件位于 public/assets/base/base.js
        $cryptKey = 'GftZqNEoBVdB2kwx';
        // iv也是一样要和前端一致
        $iv = '3zyJFPEzh5rUeUNi';
        // 然后使用openssl_decrypt来进行解密
        return openssl_decrypt($str, 'AES-128-CBC', $cryptKey, 0, $iv);
    }
}


/**
 * 检验账号格式
 */
if (!function_exists('customVerifyAccount')) {
    function customVerifyAccount($account)
    {
        if (!is_string($account) || !preg_match("/^[0-9a-z_]{5,20}$/i", $account)) {
            return '请输入5-20位账号，字符仅限于A-Za-z0-9_';
        }
        return false;
    }
}

/**
 * 检验密码格式
 */
if (!function_exists('customVerifyPassword')) {
    function customVerifyPassword($password)
    {
        $rules = config('admin.password_rules', []);
        $min = (int)($rules['length'][0] ?? 8);
        $max = (int)($rules['length'][1] ?? 20);
        $allowedSpecialChars = (string)($rules['special'] ?? '!@#$%');
        $msg = "请输入{$min}-{$max}位密码，必须包含大小写字母数字和特殊符号。字符仅限于{$allowedSpecialChars}";

        if (!is_string($password)) {
            return $msg;
        }
        // 长度校验（按字符数计算）
        $len = mb_strlen($password, 'UTF-8');
        if ($len < $min || $len > $max) {
            return $msg;
        }
        // 1. 必须包含大写字母
        if (!preg_match('/[A-Z]/', $password)) {
            return $msg;
        }
        // 2. 必须包含小写字母
        if (!preg_match('/[a-z]/', $password)) {
            return $msg;
        }
        // 3. 必须包含数字
        if (!preg_match('/[0-9]/', $password)) {
            return $msg;
        }
        // 4. 必须包含至少一个允许的特殊符号
        if (!preg_match('/[' . preg_quote($allowedSpecialChars, '/') . ']/', $password)) {
            return $msg;
        }
        // 5. 密码中不允许出现允许字符集之外的字符
        if (!preg_match('/^[A-Za-z0-9' . preg_quote($allowedSpecialChars, '/') . ']+$/', $password)) {
            return $msg;
        }
        return false;
    }
}

/**
 * 检验权限
 */
if (!function_exists('isAuth')) {
    function isAuth($function_id)
    {
        return \lz\admin\Services\UserService::loginUserHasFunction((int)$function_id);
    }
}

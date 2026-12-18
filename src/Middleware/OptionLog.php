<?php

namespace lz\admin\Middleware;

use Closure;
use Illuminate\Http\Request;
use lz\admin\Models\LogModel;

class OptionLog
{
    /**
     * 需要脱敏的参数名（小写比较）
     */
    protected $sensitiveKeys = [
        'password',
        'password_md5',
        'old_password',
        'query_password',
        'new_password',
        'confirm_password',
        'token',
        '_token',
        'code',
        'captcha',
        'secret',
    ];

    /**
     * 递归脱敏敏感字段
     * @param array $params
     * @return array
     */
    protected function desensitize(array $params)
    {
        foreach ($params as $key => $value) {
            $lower_key = strtolower((string)$key);
            if (in_array($lower_key, $this->sensitiveKeys, true) || strpos($lower_key, 'password') !== false) {
                $params[$key] = '***';
            } elseif (is_array($value)) {
                $params[$key] = $this->desensitize($value);
            }
        }
        return $params;
    }

    /**
     * 递归裁剪超长字符串值，保证 json_encode 结果始终为合法 JSON
     * @param mixed $value
     * @param int $maxLen 单个字符串值允许的最大字符数
     * @return mixed
     */
    protected function trimLongValues($value, $maxLen)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->trimLongValues($item, $maxLen);
            }
            return $value;
        }
        if (is_string($value) && mb_strlen($value, 'UTF-8') > $maxLen) {
            return mb_substr($value, 0, $maxLen, 'UTF-8') . '...[truncated]';
        }
        return $value;
    }

    /**
     * 请求日志
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            $route = strtolower($request->path());
            //只记录写操作，避免日志膨胀，且跳过日志自身的查询
            if (!in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
                && !in_array($route, ['sys/log', 'sys/log/list'], true)) {
                $params = $this->desensitize($request->all());
                $params = $this->trimLongValues($params, 2000);
                $json = json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($json === false) {
                    //含非 UTF-8 或无法序列化的内容时降级为空对象，避免写入非法 JSON
                    $json = '{}';
                }
                //整体仍超长时按字段逐个丢弃超大值，保证输出仍是合法 JSON
                if (strlen($json) > 10000) {
                    $params = $this->trimLongValues($params, 200);
                    $json = json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    if ($json === false) {
                        $json = '{}';
                    }
                }
                if (strlen($json) > 10000) {
                    $json = '{"_truncated":true}';
                }
                $model = new LogModel();
                $model->user_id = (int)$request->session()->get("user_id", 0);
                $model->ip = (string)$request->ip();
                $model->route = mb_substr($route, 0, 100, 'UTF-8');
                $model->params = $json;
                $model->save();
            }
        } catch (\Throwable $e) {
            //日志写入失败不能影响业务请求
            report($e);
        }
        return $next($request);
    }
}

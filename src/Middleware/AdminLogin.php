<?php

namespace lz\admin\Middleware;

use lz\admin\Services\UserService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminLogin
{
    /**
     * 判断登录
     * @param Request $request
     * @param Closure $next
     * @return JsonResponse|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector|mixed
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            $user_id = $request->session()->get("user_id");
            if ($user_id === null || $user_id === '' || !is_numeric($user_id)) {
                throw new \Exception('登录过期');
            }
            if (!UserService::isSuperUser() && UserService::isDisable($user_id)) {
                throw new \Exception('账号已被禁用');
            }

        } catch (\Exception $exception) {
            $method = $request->method();
            //清理失效会话，避免带着旧 session 跳转
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($method === 'GET') {
                return redirect()->route('lzadmin.login');
            } else {
                return new JsonResponse(['code' => -1, 'msg' => $exception->getMessage()], 200);
            }
        }
        return $next($request);
    }
}

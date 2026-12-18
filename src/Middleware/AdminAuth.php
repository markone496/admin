<?php

namespace lz\admin\Middleware;

use lz\admin\Services\UserService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAuth
{
    /**
     * 判断登录
     * @param Request $request
     * @param Closure $next
     * @return JsonResponse|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector|mixed
     */
    public function handle(Request $request, Closure $next)
    {
        //判断是否是超管
        if (UserService::isSuperUser()) {
            return $next($request);
        }
        $routes = UserService::getLoginUserRoutes();
        $route = strtolower($request->path());
        if (!$this->isAllowed($route, $routes)) {
            $method = $request->method();
            if ($method === 'GET') {
                return response()->view('lzadmin::errors.403', [], 403);
            }
            return new JsonResponse(['code' => 1, 'msg' => '无权访问'], 200);
        }
        return $next($request);
    }

    /**
     * 判断请求路径是否在权限路由列表中
     * @param string $route 当前请求路径（小写，无前导斜杠）
     * @param array $routes 权限路由列表
     * @return bool
     */
    private function isAllowed($route, array $routes)
    {
        $normalized = [];
        foreach ($routes as $item) {
            if (!is_string($item)) {
                continue;
            }
            $item = strtolower(trim($item, '/'));
            if ($item === '') {
                continue;
            }
            //1. 精确匹配
            if ($item === $route) {
                return true;
            }
            $normalized[] = $item;
            //2. 路由参数模式，如 model/{id}、model/{id}/list
            if (strpos($item, '{') !== false) {
                if ($this->matchParamPattern($item, $route)) {
                    return true;
                }
            }
        }
        //3. 动态路由：把请求路径中的数字段替换为 {id} 后再匹配
        $dynamicRoute = preg_replace('#/\d+(?=/|$)#', '/{id}', $route);
        if ($dynamicRoute !== $route && in_array($dynamicRoute, $normalized, true)) {
            return true;
        }
        return false;
    }

    /**
     * 路由参数模式匹配：先把字面量部分转义，再把 {xxx} 替换为 [^/]+
     * 例如 model/{id}/list 可匹配 model/5/list，也兼容字符串主键
     * @param string $item 权限配置的路由模式
     * @param string $route 当前请求路径
     * @return bool
     */
    private function matchParamPattern($item, $route)
    {
        $quoted = preg_quote($item, '#');
        $pattern = '#^' . preg_replace('/\\\\\{[^\/]+\\\\\}/', '[^/]+', $quoted) . '$#i';
        return (bool)preg_match($pattern, $route);
    }
}

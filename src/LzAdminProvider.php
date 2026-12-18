<?php

namespace lz\admin;

use Illuminate\Support\ServiceProvider;
use lz\admin\Console\DbCommand;
use lz\admin\Console\RefreshCommand;
use lz\admin\Middleware\AdminAuth;
use lz\admin\Middleware\AdminLogin;
use lz\admin\Middleware\AdminSuperUser;
use lz\admin\Middleware\OptionLog;

class LzAdminProvider extends ServiceProvider
{

    public function boot()
    {
        // 自动注册中间件别名（宿主 Kernel 中已手动注册同名别名时结果一致，无需再改 Kernel）
        $router = $this->app['router'];
        $router->aliasMiddleware('admin.login', AdminLogin::class);
        $router->aliasMiddleware('admin.auth', AdminAuth::class);
        $router->aliasMiddleware('admin.superuser', AdminSuperUser::class);
        $router->aliasMiddleware('option.log', OptionLog::class);

        // 发布配置文件
        $this->publishes([
            __DIR__ . '/config/admin.php' => config_path('admin.php'),
        ], 'lzadmin-config');

        // 发布资源文件（发布到独立目录，避免覆盖宿主 public/assets 下的同名文件）
        $this->publishes([
            __DIR__ . '/assets' => public_path((string)config('admin.asset_path', 'assets')),
        ], 'lzadmin-assets');

        // 发布视图文件（发布到 resources/views/vendor/lzadmin，避免覆盖宿主视图）
        // 视图命名空间直接指向 lzadmin 子目录，调用形如 lzadmin::login.index
        $this->loadViewsFrom(__DIR__ . '/Views/lzadmin', 'lzadmin');
        $this->publishes([
            __DIR__ . '/Views/lzadmin' => resource_path('views/vendor/lzadmin'),
        ], 'lzadmin-views');

        // 加载路由
        $this->loadRoutesFrom(__DIR__ . '/routes/admin.php');

    }

    public function register()
    {

        // 绑定配置文件
        $this->mergeConfigFrom(
            __DIR__ . '/config/admin.php', 'admin'
        );

        // 本包登录页的验证码只接受 4 位字母数字，且校验按 a-z0-9 匹配。
        // 若宿主没有显式配置验证码长度（mews/captcha 默认 9 位），这里补一个 4 位的默认值，
        // 避免全新安装时验证码展示位数与登录校验不一致。
        $captcha = $this->app['config']->get('captcha');
        if (is_array($captcha) && (!isset($captcha['default']['length']) || (int)$captcha['default']['length'] === 9)) {
            // 仅在宿主未显式设置（仍是依赖默认 9 位）时兜底，不覆盖宿主明确写下的其他长度
            $this->app['config']->set('captcha.default.length', 4);
        }

        // 注册命令
        $this->commands([
            DbCommand::class,
            RefreshCommand::class,
        ]);
    }
}

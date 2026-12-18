<?php

namespace lz\admin\Controllers;


use Illuminate\Http\Request;
use lz\admin\Models\UserModel;
use lz\admin\Services\CacheKeyService;
use lz\admin\Services\MenuService;
use lz\admin\Services\RedisService;
use lz\admin\Services\UserService;
use lz\admin\Traits\ResTrait;

class IndexController extends Controller
{

    /**
     * 登录页
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function loginView()
    {
        return $this->view('lzadmin::login.index');
    }

    /**
     * 登录
     * @param Request $request
     * @return array
     */
    public function checkLogin(Request $request)
    {
        $account = $request->input('account');
        $password = $request->input('password');
        $code = $request->input('code');
        //校验参数
        if ($verify_msg = customVerifyAccount($account)) {
            return self::error($verify_msg);
        }
        $password = customDecrypt($password);
        if (!$password) {
            return self::error('密码解析失败');
        }
        $captcha_length = (int)config('captcha.default.length', 4);
        if ($captcha_length < 1 || $captcha_length > 12) {
            $captcha_length = 4;
        }
        if (!preg_match('/^[0-9a-z]{' . $captcha_length . '}$/i', (string)$code)) {
            return self::error('请输入' . $captcha_length . '位验证码，字符仅限于a-z0-9，不区分大小写');
        }
        //校验验证码
        if (!captcha_check($code)) {
            return self::error('验证码输入错误', 2);
        }
        //加锁避免重复请求
        return RedisService::lock('admin-login:' . $account, function () use ($account, $password, $request) {
            $user_id = null;
            $user_password = null;
            //只有在调试环境且显式配置了开发者账号密码时才允许开发者账号登录
            $config = config('admin');
            $dev_account = (string)($config['dev_account'] ?? '');
            $dev_password = (string)($config['dev_password'] ?? '');
            if (config('app.debug') && $dev_account !== '' && $dev_password !== ''
                && hash_equals($dev_account, (string)UserService::passwordEncryption($account))) {
                $user_id = 0;
                $user_password = $dev_password;
            }
            //如果不是开发者账号，检测是否是系统账号
            if ($user_id === null) {
                $userModel = UserModel::query()->where('account', $account)->first();
                if (empty($userModel)) {
                    return self::error('账号有误！请核对后登录', 2);
                }
                //检验状态
                if ($userModel['is_disable']) {
                    return self::error('该账号已禁止登录', 2);
                }
                $user_id = (int)$userModel->id;
                $user_password = (string)$userModel['password_md5'];
            }
            //判断今日密码是否输入错误超过限制次数
            $max_error = max(1, (int)config('admin.login_max_error', 3));
            $passwordErrorKey = CacheKeyService::getLoginPasswordErrorTotal($account);
            $err_num = (int)RedisService::get($passwordErrorKey);
            if ($err_num >= $max_error) {
                return self::error('今日已禁止登录', 2);
            }
            //检验登录密码
            if (!hash_equals($user_password, (string)UserService::passwordEncryption($password))) {
                //设置错误次数，24 小时内有效
                $err_num++;
                RedisService::set($passwordErrorKey, $err_num, 86400);
                $left = $max_error - $err_num;
                if ($left <= 0) {
                    $msg = '尝试' . $max_error . '次验证密码失败，今日禁止登录';
                } else {
                    $msg = '密码输入错误,今日还剩' . $left . '次机会';
                }
                return self::error($msg, 2);
            }
            //登录成功，重建 session 防止会话固定
            $request->session()->regenerate();
            $request->session()->put("user_id", $user_id);
            $request->session()->regenerateToken();
            return self::success();
        });
    }

    /**
     * 退出登录（仅接受 POST 请求）
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function loginOut(Request $request)
    {
        //销毁整个 session 并重新生成 CSRF token
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('lzadmin.login');
    }

    /**
     * 框架页
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function indexView()
    {
        //获取所有可访问菜单
        $access_menus = RedisService::get(CacheKeyService::SYS_ACCESS_MENU);
        if (empty($access_menus) || !is_array($access_menus)) {
            $access_menus = [];
        }
        $user = UserService::getUserInfoById(session('user_id'));
        //非超管仅展示有权限访问的菜单
        if (!UserService::isSuperUser()) {
            $menu_ids = UserService::getLoginUserMenuIds();
            $menu_ids = array_map('intval', (array)$menu_ids);
            $access_menus = array_values(array_filter($access_menus, function ($item) use ($menu_ids) {
                if (!is_array($item) && !is_object($item)) {
                    return false;
                }
                $item = (array)$item;
                $menu_id = $item['id'] ?? null;
                return $menu_id !== null && in_array((int)$menu_id, $menu_ids, true);
            }));
        }
        $menus = MenuService::getLoginMenu();
        return $this->view('lzadmin::index.index', compact('menus', 'user', 'access_menus'));
    }

    /**
     * 首页
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function homeView()
    {
        return $this->view('lzadmin::index.main');
    }

    /**
     * 主页（/sys/main）
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function mainView()
    {
        return $this->view('lzadmin::index.main');
    }

    /**
     * 修改密码页
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function passwordView()
    {
        return $this->view('lzadmin::index.password');
    }

    /**
     * 修改密码
     * @param Request $request
     * @return array
     */
    public function updatePassword(Request $request)
    {
        $id = $request->session()->get('user_id');
        if ($id === null || $id === '') {
            return self::error('请先登录');
        }
        if ((int)$id === 0) {
            return self::error('开发者账号请在配置文件中修改密码');
        }
        $old_password = $request->input('old_password');
        $password = $request->input('password');
        $query_password = $request->input('query_password');
        if (empty($old_password) || empty($password) || empty($query_password)) {
            return self::error('密码不能为空');
        }
        if ($password != $query_password) {
            return self::error('确认密码输入不一样');
        }
        if ($verify_msg = customVerifyPassword($password)) {
            return self::error($verify_msg);
        }
        $userModel = UserModel::find($id);
        if (empty($userModel)) {
            return self::error('数据不存在');
        }
        if (!hash_equals((string)$userModel->password_md5, (string)UserService::passwordEncryption($old_password))) {
            return self::error('原密码错误');
        }
        $userModel->password_md5 = UserService::passwordEncryption($password);
        $result = $userModel->update();
        if ($result === false) {
            return self::error('保存失败');
        }
        return self::success();
    }

}

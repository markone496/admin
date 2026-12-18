@extends('lzadmin::layouts.app')
@section('title', '首页')
@section('styles')
    <style>
        .welcome-card {
            padding: 30px;
        }
        .welcome-card h2 {
            font-size: 20px;
            margin-bottom: 10px;
        }
        .welcome-card p {
            color: #999;
            line-height: 26px;
        }
    </style>
@endsection
@section('content')
    <div class="layui-fluid">
        <div class="layui-row layui-col-space15">
            <div class="layui-col-md12">
                <div class="layui-card">
                    <div class="layui-card-header">欢迎使用{{ config('admin.name') ?: '管理后台' }}</div>
                    <div class="layui-card-body welcome-card">
                        <h2>您好，{{ session('user_id') === 0 ? '开发者' : (optional(\lz\admin\Services\UserService::getUserInfoById(session('user_id')))['nickname'] ?? '管理员') }}</h2>
                        <p>请从左侧菜单选择要使用的功能。如需自定义首页内容，可编辑 resources/views/vendor/lzadmin/index/main.blade.php。</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
@endsection

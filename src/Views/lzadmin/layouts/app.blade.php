<!DOCTYPE html>
<html>
<head>
    <title>@yield('title')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <meta name="referrer" content="no-referrer">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <link rel="stylesheet" href="{{customAsset('layuiadmin/layui/css/layui.css')}}" media="all">
    <link rel="stylesheet" href="{{customAsset('layuiadmin/style/admin.css')}}" media="all">
    <link rel="stylesheet" href="{{customAsset('base/base.css')}}">
    <link rel="stylesheet" href="{{customAsset('base/jquery-ui.css')}}">
    <link rel="stylesheet" href="{{customAsset('base/wangeditor.css')}}">
    @yield('styles')
</head>
<body>
@yield('content')
<script src="{{customAsset('base/jquery-3.6.0.min.js')}}"></script>
<script src="{{customAsset('base/wangeditor.js')}}"></script>
<script src="{{customAsset('base/jquery-ui.js')}}"></script>
<script src="{{customAsset('layuiadmin/layui/layui.js')}}"></script>
<script src="{{customAsset('base/crypto-js.min.js')}}"></script>
<script src="{{customAsset('base/xlsx.full.min.js')}}"></script>
<script src="{{customAsset('base/base.js')}}"></script>
<script src="{{customAsset('base/xmSelect.js')}}"></script>
@yield('scripts')
</body>
</html>

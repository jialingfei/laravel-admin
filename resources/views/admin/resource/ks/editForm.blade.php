@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>编辑微博应用</h2>
            <span style="color:red">编辑登录账号，用于与粉丝通绑定，仅可编辑一次，请对应填写</span>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.ksEdit') }}" method="post">
                <input type="hidden" name="id" value="{{$ks['id']}}"/>
                {{csrf_field()}}
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>应用名称</label>
                    <div class="layui-input-inline">
                        <input type="text" name="app_name"  value="{{$ks->app_name}}" placeholder="" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>登陆账号</label>
                    <div class="layui-input-inline">
                        <input type="text" name="app_account" autocomplete="new-password" {{ $ks->app_account ? 'disabled' :'' }} value="{{$ks->app_account}}" lay-verify="required" placeholder="请输入登录账号" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>登陆密码</label>
                    <div class="layui-input-inline">
                        <input type="password" name="app_password" autocomplete="new-password" value="{{$ks->app_password}}"  placeholder="方便调试，非必填" class="layui-input">
                    </div>
                </div>

                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
                        <a class="layui-btn" href="{{route('admin.resource.ksIndex')}}">返 回</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

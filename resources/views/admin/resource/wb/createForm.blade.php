@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>新增微博应用</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.wb.create') }}" method="post">
                {{csrf_field()}}
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>应用名称</label>
                    <div class="layui-input-inline">
                        <input type="text" name="app_name" value="" lay-verify="required" placeholder="请输入" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>应用ID</label>
                    <div class="layui-input-inline">
                        <input type="text" name="app_id" value="" lay-verify="required" placeholder="请输入" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>应用密钥</label>
                    <div class="layui-input-inline">
                        <input type="text" name="app_secret" value="" lay-verify="required" placeholder="请输入" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>应用账户</label>
                    <div class="layui-input-inline">
                        <input type="text" name="app_number" value="" lay-verify="required" placeholder="请输入" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>微博账号</label>
                    <div class="layui-input-inline">
                        <input type="text" name="app_account" value="" lay-verify="required" placeholder="请输入" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>微博密码</label>
                    <div class="layui-input-inline">
                        <input type="text" name="app_password" value="" lay-verify="required" placeholder="请输入" class="layui-input">
                    </div>
                </div>


                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
                        <a class="layui-btn" href="{{route('admin.resource.wbIndex')}}">返 回</a>
                    </div>
                </div>

            </form>
        </div>
    </div>
@endsection

@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <div class="layui-form">
                @include('admin.system.permission._form_search')
            </div>
        </div>
        <div class="layui-card-body">
            <table id="dataTable" lay-filter="dataTable"></table>
            <script type="text/html" id="statustpl">
                <input type="checkbox" name="lock" value="@{{d.id}}" title="启用" lay-filter="lock" lay-event="status" @{{d.status== '1'  ? 'checked' : ''}}>
            </script>
            <script type="text/html" id="options">
                <div class="layui-btn-group">
                    <a class="layui-btn layui-btn-sm" lay-event="edit">编辑</a>
                    <a class="layui-btn layui-btn-danger layui-btn-sm" lay-event="delete">删除</a>
                </div>
            </script>
        </div>
    </div>
@endsection
@section('script')
    @include('admin.system.permission._js')
@endsection

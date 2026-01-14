@extends('admin.base')

@section('content')
    <div class="layui-card layui-form">
        <div class="layui-card-header layuiadmin-card-header-auto">
            @include('admin.system.user._form_user_search')
        </div>
        <div class="layui-card-body">
            <table id="dataTable" lay-filter="dataTable"></table>
            <script type="text/html" id="auto">
                @{{d.LAY_TABLE_INDEX+1}}
            </script>
            <script type="text/html" id="statustpl">
                <input type="checkbox" name="lock" value="@{{d.id}}" title="正常"
                       lay-filter="lock" lay-event="status" @{{d.status== '1'  ? 'checked' : ''}}>
            </script>
            <script type="text/html" id="options">
                <div class="layui-btn-group">
                    <a class="layui-btn layui-btn-sm" lay-event="edit">编辑</a>
                </div>
            </script>
        </div>
    </div>
@endsection
@section('script')
    @include('admin.system.user._js')
@endsection

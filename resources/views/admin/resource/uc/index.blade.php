@extends('admin.base')

@section('content')
    <div class="layui-card layui-form">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <div class="layui-inline">
                <label class="layui-form-label">账户id：</label>
                <div class="layui-input-inline">
                    <input name="account_id" autocomplete="off" class="layui-input" id="account_id"/>
                </div>
            </div>
            <div class="layui-inline">
                <label class="layui-form-label">昵称/备注：</label>
                <div class="layui-input-inline">
                    <input name="nickname" autocomplete="off" class="layui-input" id="nickname"/>
                </div>
            </div>
            <div class="layui-inline">
                <label class="layui-form-label">uc登陆账号：</label>
                <div class="layui-input-inline">
                    <input name="username" autocomplete="off" class="layui-input" id="username"/>
                </div>
            </div>

            <div class="layui-inline">
                <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
                <button class="layui-btn layui-btn-primary" id="refresh"/>刷新</button>
                <a class="layui-btn layui-btn-primary" href="{{ route('admin.resource.ucAccountCreateForm') }}">添加账户</a>
            </div>

        <div class="layui-card-body">
            <table id="dataTable" lay-filter="dataTable"></table>
            <script type="text/html" id="options">
                <div class="layui-btn-group">
                    @{{# if(d.account_id == '') { }}
                    <a class="layui-btn layui-btn-sm layui-btn-warm" lay-event="ucAccountSet">联调</a>
                    @{{# } }}
                    <a class="layui-btn layui-btn-sm" lay-event="edit">编辑</a>
                </div>
            </script>
        </div>
    </div>
@endsection
@section('script')
    <script>
        layui.use(['layer', 'table', 'form'], function () {
            var table = layui.table;
            var layer = layui.layer;
            var laydate = layui.laydate;
            var form = layui.form;

            var dataTable = table.render({
                elem: '#dataTable'
                //, height: 1000
                , url: "{{ route('admin.resource.ucAccountList') }}"
                , page: true
                , even: true//开启隔行背景颜色
                , cols: [[
                    {field: 'account_id', title: '账户id',width:120}
                    ,{field: 'company_name', title: '公司名称',width:170}
                    ,{field: 'nickname', title: '昵称/备注',width:200}
                    , {field: 'username', title: '登陆用户名',width:150}
                    , {field: 'token', title: 'token',width: 350,style:"color:green"}
                    , {field: 'create_name', title: '创建者',width: 120}
                    , {field: 'created_at', title: '创建时间',width: 200}
                    , {fixed: 'right',title: '操作', toolbar: '#options' ,width: 150, align: 'center'}
                ]]
                , done: function () {
                    $(".layui-table-main tr").each(function (index, val) {
                        $(".layui-table-fixed").each(function () {
                            $($(this).find(".layui-table-body tbody tr")[index]).height($(val).height());
                        });
                    });
                    $(".layui-table-header tr").each(function (index, val) {
                        $(".layui-table-fixed").each(function () {
                            $($(this).find(".layui-table-header thead tr")[index]).height($(val).height());
                        });
                    });

                }
            });
            //搜索
            $('#search').click(function () {
                var account_id = $('#account_id').val();
                var nickanme = $('#nickanme').val();
                var username = $('#username').val();
                dataTable.reload({
                    where: {
                        account_id: account_id,
                        nickanme: nickanme,
                        username: username,
                    },
                    page: {curr: 1}
                });
            });
            //刷新
            $('#refresh').click(function () {
                var account_id = $('#account_id').val();
                var nickanme = $('#nickanme').val();
                var username = $('#username').val();
                dataTable.reload({
                    where: {
                        account_id: account_id,
                        nickanme: nickanme,
                        username: username,
                    },
                    page: {curr: 1}
                });
            });
            table.on('tool(dataTable)', function (obj) {
                var data = obj.data;
                var event = obj.event;
                if(event === 'ucAccountSet'){ //联调
                    $.post("{{ route('admin.resource.ucAccountSetInfo') }}", {id: data.id}, function (result) {
                        if (result.code === 0) {
                            dataTable.reload();
                        }
                        layer.msg(result.msg);
                    });
                }
            });
        });
    </script>

@endsection

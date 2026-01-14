@extends('admin.base')

@section('content')
<div class="layui-card layui-form">
    <div class="layui-card-header layuiadmin-card-header-auto">
        <div class="layui-inline">
            <label class="layui-form-label" style="width:150px;">应用账户：</label>
            <div class="layui-input-inline">
                <input name="app_account" autocomplete="off" class="layui-input" id="app_account"/>
            </div>
        </div>
        <div class="layui-inline">
            <label class="layui-form-label">应用名称：</label>
            <div class="layui-input-inline">
                <input name="app_name" autocomplete="off" class="layui-input" id="app_number"/>
            </div>
        </div>
        <div class="layui-inline">
            <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
            <input type="hidden" id="auth_url" value='https://developers.e.kuaishou.com/tools/authorize?app_id=165901128&scope=%5B%22ad_query%22%2C%22ad_manage%22%2C%22report_service%22%2C%22account_service%22%2C%22public_dmp_service%22%2C%22public_agent_service%22%2C%22public_account_service%22%5D&redirect_uri=https://click.palm-ad.cn/api/kuaishou/callBack&state=abcd&oauth_type=advertiser&state={"userid":{{ $userid }}}'>
            <a class="layui-btn layui-btn-primary" style="color:green;" href='javascript:void(0);' onclick="auth_click()">添加/更新 授权</a>
        </div>
    </div>
    <div class="layui-card-body">
        <table id="dataTable" lay-filter="dataTable"></table>
        <script type="text/html" id="statustpl">
            <input type="checkbox" name="lock" value="@{{d.id}}" title="正常" lay-filter="lock" lay-event="status" @{{d.status== '1'  ? 'checked' : ''}}>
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
<script>
    layui.use(['layer', 'table', 'form'], function () {
        var table = layui.table;
        var form = layui.form;

        var dataTable = table.render({
            elem: '#dataTable'
            , height: 'full-200'
            , url: "{{ route('admin.resource.ksIndexList') }}"
            , page: true
            , even: true//开启隔行背景颜色
            , limit: 20
            , cols: [[
                {field: 'id', title: 'ID', width: 80}
                , {field: 'app_id', title: '应用ID'}
                , {field: 'app_name', title: '应用名称'}
                , {field: 'app_account', title: '登陆账号'}
                , {field: 'access_token', title: 'token'}
                , {field: 'expires_in', title: 'token有效截止',templet: function (d) {

                        var expires_in = d.expires_in * 1000;
                        if (Date.now() > expires_in){
                            return '<span style="color: red"> '+ layui.util.toDateString(expires_in) + '</span>';
                        }else{
                            return '<span style="color: green">'+ layui.util.toDateString(expires_in)  +'</span>';
                        }
                    }}
                , {field: 'refresh_expires_in', title: 'refresh_token截止',templet: function (d) {

                        var refresh_expires_in = d.refresh_expires_in * 1000;
                        if (Date.now() > refresh_expires_in){
                            return '<span style="color: red"> '+ layui.util.toDateString(refresh_expires_in) + '</span>';
                        }else{
                            return '<span style="color: green">'+ layui.util.toDateString(refresh_expires_in)  +'</span>';
                        }
                    }}
                , {field: 'created_at', title: '创建时间'}
                , {field: 'create_name', title: '创建者'}
                , {fixed: 'right', title: '操作', align: 'center' , toolbar: '#options'}
            ]]
        });

        $('#search').click(function () {
            var app_account = $('#app_account').val();
            var app_name    = $('#app_name').val();
            var status      = $('#status').val();
            dataTable.reload({
                where: {
                    app_account: app_account,
                    app_name: app_name,
                    status: status
                },
                page: {curr: 1}
            });
        });


        table.on('tool(dataTable)', function (obj) {
            var data = obj.data;
            var event = obj.event;
            if (event === 'edit') { //编辑
                location.href = '/admin/resource/ksEditFrom/' + data.id;
            }
        });
    });
    function auth_click(){
        var auth_url = $("#auth_url").val();
        //console.log(auth_url);
        window.open(auth_url,'newindow','height=600,width=900,top=0,left=0,toolbar=no,menubar=no,scrollbars=no,resizable=no,location=no,status=no');
    }
</script>

@endsection

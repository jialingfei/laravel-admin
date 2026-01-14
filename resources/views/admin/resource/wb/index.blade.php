@extends('admin.base')

@section('content')
<div class="layui-card layui-form">
    <div class="layui-card-header layuiadmin-card-header-auto">
        <div class="layui-inline">
            <label class="layui-form-label" style="width:150px;">粉丝通账号：</label>
            <div class="layui-input-inline">
                <input name="app_account" autocomplete="off" class="layui-input" id="app_account"/>
            </div>
        </div>
        <div class="layui-inline">
            <label class="layui-form-label">UID：</label>
            <div class="layui-input-inline">
                <input name="app_number" autocomplete="off" class="layui-input" id="app_number"/>
            </div>
        </div>
        <div class="layui-inline">
            <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
            <input type="hidden" id="auth_url" value='https://api.biz.weibo.com/oauth/authorize?client_id=202206308699219100&redirect_uri=https://click.palm-ad.cn/api/weibo/callBack&response_type=code&state={"wb_app_id":99999,"userid":{{ $userid }}}&scope=ads_management'">
            <a class="layui-btn layui-btn-primary" style="color:green;" href='javascript:void(0);' onclick="auth_click()">添加/更新 授权</a>
        </div>
        <div style="text-align:center;">当操作中出现<span style="color:red">更新授权</span>时，请<span style="color:red">退出浏览器登录的其他微博账户</span>，并<span style="color:red">登录当前需要操作授权的粉丝通账号进行更新授权</span></div>
    </div>
    <div class="layui-card-body">
        <table id="dataTable" lay-filter="dataTable"></table>
        <script type="text/html" id="statustpl">
            <input type="checkbox" name="lock" value="@{{d.id}}" title="正常" lay-filter="lock" lay-event="status" @{{d.status== '1'  ? 'checked' : ''}}>
        </script>
        <script type="text/html" id="options">
            <div class="layui-btn-group">
                @{{# if(d.access_token == '') { }}
                    <a class="layui-btn layui-btn-sm layui-btn-normal" href="/admin/weibo/authUrl/@{{d.id}}" target="_blank">授权</a>
                @{{# } }}
                @{{# if(d.access_token != '' && d.refresh_expires_in < (Date.parse(new Date())/1000) + 86400 * 10 ){ }}
                    <a class="layui-btn layui-btn-sm layui-btn-normal" href='https://api.biz.weibo.com/oauth/authorize?client_id=202206308699219100&redirect_uri=https://click.palm-ad.cn/api/weibo/callBack&response_type=code&state={"wb_app_id":99999,"userid":{{ $userid }}}&scope=ads_management' target="_blank">更新授权</a>
                @{{# } }}
                @{{# if(d.is_open == 0) { }}
                    <a class="layui-btn layui-btn-sm layui-btn-warm" lay-event="open">联调</a>
                @{{# } }}
                <a class="layui-btn layui-btn-sm" lay-event="edit">编辑</a>
                @if($is_role)
                    <a class="layui-btn layui-btn-sm" lay-event="editInfo">基本信息</a>
                @endif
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
            , url: "{{ route('admin.resource.wb.wbIndexList') }}"
            , page: true
            , even: true//开启隔行背景颜色
            , limit: 20
            , cols: [[
                {field: 'id', title: 'ID', width: 80}
                , {field: 'app_account', title: '粉丝通登陆账号',width: 200}
                , {field: 'account_name', title: '粉丝通名称',width: 200}
                , {field: 'app_number', title: '粉丝通UID',width: 130}
                , {field: 'app_name', title: '应用名称',width: 150}
                , {field: 'app_id', title: '应用ID',width: 200}
                , {field: 'access_token', title: 'token',width: 100}
                , {field: 'expires_in', title: 'token有效截止',width: 180,templet: function (d) {

                        var expires_in = d.expires_in * 1000;
                        if (Date.now() > expires_in){
                            return '<span style="color: red"> '+ layui.util.toDateString(expires_in) + '</span>';
                        }else{
                            return '<span style="color: green">'+ layui.util.toDateString(expires_in)  +'</span>';
                        }
                    }}
                , {field: 'refresh_end_time', title: 'refresh_token截止',width: 180,templet: function (d) {

                        var refresh_expires_in = d.refresh_expires_in * 1000;
                        if (Date.now() > refresh_expires_in){
                            return '<span style="color: red"> '+ layui.util.toDateString(refresh_expires_in) + '</span>';
                        }else{
                            return '<span style="color: green">'+ layui.util.toDateString(refresh_expires_in)  +'</span>';
                        }
                    }}
                , {field: 'created_at', title: '创建时间',width: 180}
                , {field: 'create_name', title: '创建者',width: 120}
                , {fixed: 'right', title: '操作', align: 'center', width: 300 , toolbar: '#options'}
            ]]
        });

        $('#search').click(function () {
            var app_account = $('#app_account').val();
            var app_number = $('#app_number').val();
            var status   = $('#status').val();
            dataTable.reload({
                where: {
                    app_account: app_account,
                    app_number: app_number,
                    status: status
                },
                page: {curr: 1}
            });
        });



        table.on('tool(dataTable)', function (obj) {
            var data = obj.data;
            var event = obj.event;
            if (event === 'edit') { //编辑
                location.href = '/admin/resource/wbEditFrom/' + data.id;
            }else if(event === 'editInfo'){//编辑粉丝通基本信息
                layer.open({
                    type: 2,
                    title: '编辑粉丝通基本信息',
                    closeBtn: 1,
                    shadeClose: true,
                    area: ['650px', '600px'],       //area: ['380px', '90%']
                    content: '/admin/resource/wbEditInfo/' + data.id
                });
                //location.href = '/admin/resource/wbEditInfo/' + data.id;
            }else if(event === 'open'){ //联调
                $.post("{{ route('admin.weibo.open') }}", {id: data.id}, function (result) {
                    if (result.code === 0) {
                        dataTable.reload();
                    }
                    layer.msg(result.msg);
                });
            }else if(event === 'refresh'){ //更新token
                $.post("{{ route('admin.weibo.refresh') }}", {id: data.id}, function (result) {
                    if (result.code === 0) {
                        dataTable.reload();
                    }
                    layer.msg(result.msg);
                });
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

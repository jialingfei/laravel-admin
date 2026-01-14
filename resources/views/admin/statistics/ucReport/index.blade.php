@extends('admin.base')

@section('content')
    <div class="layui-card layui-form">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <div class="layui-inline laydate">
                <label class="layui-form-label">登陆账号：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="uc_app_name" autocomplete="off" class="layui-input" id="uc_app_name"/>
                </div>
            </div>
            <div class="layui-inline laydate">
                <label class="layui-form-label">数据时间：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="date" autocomplete="off" class="layui-input" id="start_time"/>
                </div>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="date" autocomplete="off" class="layui-input" id="end_time"/>
                </div>
            </div>
            <div class="layui-inline">
                <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
                <button class="layui-btn layui-btn-primary" id="refresh"/>刷新</button>
                <a class="layui-btn layui-btn-primary" style="color:green" id="down">导出当前</a>
            </div>
        </div>
        <div style="text-align: center"><span style="color:green;">暂时不做求和计算，仅展示每天数据&nbsp;</span><span style="color:red">数据每小时更新</span></div>
        <div class="layui-card-body">
            <table id="dataTable" lay-filter="dataTable"></table>
            <script type="text/html" id="options">
                <div class="layui-btn-group">
                    <a class="layui-btn layui-btn-sm" lay-event="detail">查看</a>
                </div>
            </script>
        </div>
    </div>
@endsection
@section('script')
    @include('common._js_date')
    <script>
        layui.use(['layer', 'table', 'form'], function () {
            var table = layui.table;
            var layer = layui.layer;
            var laydate = layui.laydate;
            var form = layui.form;

            var dataTable = table.render({
                elem: '#dataTable'
                , url: "{{ route('admin.statistics.ucReportList') }}"
                , page: true
                , even: true//开启隔行背景颜色
                , cols: [[
                    {field: 'account_id', title: '账户uid',width:110}
                    ,{field: 'username', title: 'uc账户',width: 200}
                    , {field: 'date', title: '日期',width: 120}
                    , {field: 'srch', title: '展现'}
                    , {field: 'click', title: '点击数'}
                    , {field: 'consume', title: '消耗（元）',style:"color:green"}
                    , {field: 'ctr', title: '点击率'}
                    , {field: 'acp', title: '点击均价'}
                    , {field: 'cpm', title: '千次展现均价'}
                    , { title: '操作', toolbar: '#options' ,width: 100, align: 'center'}
                ]]
            });
            //搜索
            $('#search').click(function () {
                var uc_app_name = $('#uc_app_name').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();
                dataTable.reload({
                    where: {
                        uc_app_name: uc_app_name,
                        start_time: start_time,
                        end_time: end_time,
                    },
                    page: {curr: 1}
                });
            });
            //刷新
            $('#refresh').click(function () {
                var uc_app_name = $('#uc_app_name').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();
                dataTable.reload({
                    where: {
                        uc_app_name: uc_app_name,
                        start_time: start_time,
                        end_time: end_time,
                    },
                    page: {curr: 1}
                });
            });

            //导出
            $('#down').click(function () {
                var uc_app_name = $('#uc_app_name').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();

                location.href = '/admin/statistics/downUcReportData?uc_app_name=' + uc_app_name + '&start_time=' + start_time + '&end_time=' + end_time;
            });

            table.on('tool(dataTable)', function (obj) {
                var data  = obj.data;
                var event = obj.event;
                if (event === 'detail') {

                    layer.open({
                        type: 2,
                        title: '数据详细',
                        closeBtn: 0,
                        shadeClose: true,
                        area: ['600px', '530px'],       //area: ['380px', '90%']
                        content: '/admin/statistics/ucReportDetail/' + data.id
                    });

                    // location.href = '/admin/statistics/orderDetail/' + data.id;
                }
            });


        });
    </script>

@endsection

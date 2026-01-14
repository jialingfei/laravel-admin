@extends('admin.base')

@section('content')
    <div class="layui-card layui-form">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <div class="layui-inline">
                <label class="layui-form-label">微博：</label>
                <div class="layui-input-inline">
                    <select name="wb_app_id" id="wb_app_id" lay-search>
                        <option value=""></option>
                        @foreach($wbList as $value)
                            <option value="{{ $value['id'] }}">{{ $value['app_account'] }} -- {{ $value['account_name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="layui-inline laydate">
                <label class="layui-form-label">计划搭建：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="date" autocomplete="off" class="layui-input" id="start_time"/>
                </div>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="date" autocomplete="off" class="layui-input" id="end_time"/>
                </div>
            </div>
            <div class="layui-inline laydate">
                <label class="layui-form-label">计划id：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="plan_id" autocomplete="off" class="layui-input" id="plan_id"/>
                </div>
            </div>
            <div class="layui-inline laydate">
                <label class="layui-form-label">投放链接：</label>
                <div class="layui-input-inline" style="width:200px;">
                    <input name="url" autocomplete="off" placeholder="模糊搜索" class="layui-input" id="url"/>
                </div>
            </div>
            <div class="layui-inline">
                <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
                <button class="layui-btn layui-btn-primary" id="refresh"/>刷新</button>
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
                , url: "{{ route('admin.statistics.wbPlanList') }}"
                , page: true
                , even: true//开启隔行背景颜色
                , cols: [[
                    {field: 'customer_id', title: '账户uid',width:110}
                    ,{field: 'customer_name', title: '账户名称',width: 200}
                    ,{field: 'campaign_id', title: '系列id',width: 100}
                    ,{field: 'plan_id', title: '计划id',width: 100,style:"color:green"}
                    ,{field: 'name', title: '计划名称',width: 200}
                    ,{field: 'subject_obj_url', title: '投放链接'}
                    , {field: 'create_time', title: '创建日期',width: 170}
                    //, { title: '操作', toolbar: '#options' ,width: 100, align: 'center'}
                ]]
            });
            //搜索
            $('#search').click(function () {
                var wb_app_id = $('#wb_app_id').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();
                var plan_id = $('#plan_id').val();
                var url = $('#url').val();
                dataTable.reload({
                    where: {
                        wb_app_id: wb_app_id,
                        start_time: start_time,
                        end_time: end_time,
                        plan_id: plan_id,
                        url: url,
                    },
                    page: {curr: 1}
                });
            });
            //刷新
            $('#refresh').click(function () {
                var wb_app_id = $('#wb_app_id').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();
                var plan_id = $('#plan_id').val();
                var url = $('#url').val();
                dataTable.reload({
                    where: {
                        wb_app_id: wb_app_id,
                        start_time: start_time,
                        end_time: end_time,
                        plan_id: plan_id,
                        url: url,
                    },
                    page: {curr: 1}
                });
            });

            //导出
            $('#down').click(function () {
                var wb_app_id = $('#wb_app_id').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();

                location.href = '/admin/statistics/downWbReportData?wb_app_id=' + wb_app_id + '&start_time=' + start_time + '&end_time=' + end_time;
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
                        content: '/admin/statistics/wbReportDetail/' + data.id
                    });

                    // location.href = '/admin/statistics/orderDetail/' + data.id;
                }
            });


        });
    </script>

@endsection

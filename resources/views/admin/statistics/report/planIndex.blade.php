@extends('admin.base')

@section('content')
    <div class="layui-card layui-form">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <div class="layui-inline laydate">
                <label class="layui-form-label">账户uid：</label>
                <div class="layui-input-inline" style="width:300px;">
                    <input name="account_id" autocomplete="off" class="layui-input" id="account_id" placeholder=""/>
                </div>
            </div>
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
                <label class="layui-form-label">数据时间：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="date" autocomplete="off" class="layui-input" id="start_time"/>
                </div>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="date" autocomplete="off" class="layui-input" id="end_time"/>
                </div>
            </div>
            <div class="layui-inline laydate">
                <label class="layui-form-label">计划id：</label>
                <div class="layui-input-inline" style="width:300px;">
                    <input name="plan_id" autocomplete="off" class="layui-input" id="plan_id" placeholder="微博计划id，格式 111或11,22,33(英文,隔开)"/>
                </div>
            </div>
            <div class="layui-inline laydate">
                <label class="layui-form-label">投放链接：</label>
                <div class="layui-input-inline" style="width:300px;">
                    <input name="url" autocomplete="off" class="layui-input" id="url" placeholder="模糊搜索"/>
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
                , url: "{{ route('admin.statistics.wbPlanReportList') }}"
                , page: true
                , even: true//开启隔行背景颜色
                , cols: [[
                    {field: 'account_id', title: '账户uid',width:110}
                    ,{field: 'app_account', title: '粉丝通账户',width: 200}
                    ,{field: 'account_name', title: '粉丝通名称',width: 200}
                    ,{field: 'plan_id', title: '计划id',width: 100}
                    ,{field: 'name', title: '计划名称',width: 250}
                    , {field: 'date', title: '日期',width: 120}
                    , {field: 'subject_obj_url', title: '投放链接',width:250}
                    , {field: 'pv', title: '曝光',width:80}
                    , {field: 'ecpm', title: '千次曝光成本',width:80}
                    , {field: 'consume', title: '消耗（元）',style:"color:green",width:80}
                    , {field: 'bhv_71000028_gmv', title: '商品订单GMV（元）',width:80}
                    , {field: 'bhv_71000028_roi', title: '商品订单ROI',width:80}
                    , {field: 'landpage_transform', title: '落地页转化数',width:80}
                    , {field: 'landpage_transform_cost', title: '落地页转化成本',width:80}
                ]]
            });
            //搜索
            $('#search').click(function () {
                var account_id = $('#account_id').val();
                var wb_app_id = $('#wb_app_id').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();
                var plan_id = $('#plan_id').val();
                var url = $('#url').val();
                dataTable.reload({
                    where: {
                        account_id: account_id,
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
                var account_id = $('#account_id').val();
                var wb_app_id = $('#wb_app_id').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();
                var plan_id = $('#plan_id').val();
                var url = $('#url').val();
                dataTable.reload({
                    where: {
                        account_id: account_id,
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
                var account_id = $('#account_id').val();
                var wb_app_id = $('#wb_app_id').val();
                var start_time = $('#start_time').val();
                var end_time = $('#end_time').val();
                var plan_id = $('#plan_id').val();
                var url = $('#url').val();

                location.href = '/admin/statistics/downWbPlanReportData?account_id=' + account_id + 'wb_app_id=' + wb_app_id + '&start_time=' + start_time + '&end_time=' + end_time + '&plan_id=' + plan_id + '&url=' + url;
            });



        });
    </script>

@endsection

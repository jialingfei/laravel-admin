@extends('admin.base')

@section('content')
    <div class="layui-card layui-form">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <div class="layui-inline laydate">
                <label class="layui-form-label">账号ID：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="uc_app_name" autocomplete="off" class="layui-input" id="uc_app_name"/>
                </div>
            </div>
            <div class="layui-inline laydate">
                <label class="layui-form-label">数据时间：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="date" autocomplete="off" class="layui-input" id="start_time" placeholder="开始日期"/>
                </div>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="date" autocomplete="off" class="layui-input" id="end_time" placeholder="结束日期"/>
                </div>
            </div>

            <div class="layui-inline">
                <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
                <button class="layui-btn layui-btn-primary" id="refresh"/>刷新</button>
{{--                <a class="layui-btn layui-btn-primary" style="color:green" id="down">导出当前</a>--}}
            </div>
        </div>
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
                , url: "{{ route('admin.statistics.ksReportList') }}"
                , page: true
                , even: true            //开启隔行背景颜色
                , totalRow: true        //开启总计
                , cols: [[
                    {field: 'advertiser_id', title: '账户ID'}
                    ,{field: 'charge', title: '花费',style:"color:green"}
                    , {field: 'bclick', title: '行为数'}
                    , {field: 'show', title: '封面曝光数',width: 120}
                    , {field: 'photo_click', title: '封面点击数'}
                    , {field: 'aclick', title: '素材曝光数'}
                    , {field: 'played_num', title: '播放数'}
                    , {field: 'event_pay', title: '付费次数'}
                    , {field: 'event_pay_purchase_amount', title: '付费金额'}
                    , {field: 'event_pay_roi', title: 'roi'}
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

        });
    </script>

@endsection

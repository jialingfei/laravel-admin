@extends('admin.base')

@section('content')
    <div class="layui-card layui-form">
        <div class="layui-card-header layuiadmin-card-header-auto">

            <div class="layui-inline laydate">
                <label class="layui-form-label">点击时间：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="starttime" class="layui-input" id="start_time"/>
                </div>
                <div class="layui-input-inline" style="width: 100px;">
                    <input name="endtime" class="layui-input" id="end_time"/>
                </div>
            </div>
            <div class="layui-inline laydate">
                <label class="layui-form-label">付款时间：</label>
                <div class="layui-input-inline" style="width:100px;">
                    <input name="orderstarttime" AUTOCOMPLETE="off" class="layui-input" id="order_start_time"/>
                </div>
                <div class="layui-input-inline" style="width: 100px;">
                    <input name="orderendtime" AUTOCOMPLETE="off" class="layui-input" id="order_end_time"/>
                </div>
            </div>

            <div class="layui-inline">
                <label class="layui-form-label">pid：</label>
                <div class="layui-input-inline">
                    <input name="pid" AUTOCOMPLETE="off" class="layui-input" id="pid"/>
                </div>
            </div>

            <div class="layui-inline">
                <label class="layui-form-label">是否上报：</label>
                <div class="layui-input-inline" style="width:90px;">
                    <select name="status" id="status">
                        <option value="">全部</option>
                        <option value="1">已上报</option>
                        <option value="2">未上报</option>
                    </select>
                </div>
            </div>
            <div class="layui-inline">
                <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
            </div>
            {{--            <div style="text-align: right;"><button type="button" class="layui-btn layui-btn-xs" id="yihuo">上报不显示,疑惑?</button></div>--}}


        </div>
        <div class="layui-card-body">
            <table id="dataTable" lay-filter="dataTable"></table>
            <script type="text/html" id="statustpl">
                <input type="checkbox" name="lock" value="@{{d.id}}" title="正常"
                       lay-filter="lock" lay-event="status" @{{d.status== '1'  ? 'checked' : ''}}>
            </script>
            <script type="text/html" id="options">
                <div class="layui-btn-group">
{{--                    <a class="layui-btn layui-btn-sm" lay-event="detail">查看</a>--}}
                </div>
            </script>
        </div>
    </div>
@endsection
@section('script')
    @include('common._js_date')

    <script>
        layui.use(['layer', 'table', 'form'], function () {
            var table   = layui.table;
            var form    = layui.form;
            var laydate = layui.laydate;

            var dataTable = table.render({
                elem: '#dataTable'
                , height: 'full-200'
                , url: "{{ route('admin.statistics.ucToJdOrderList') }}"
                , page: true
                , even: true//开启隔行背景颜色
                , limit: 20
                , cols: [[
                    {field: 'id', title: 'ID', width: 80}
                    , {field: 'position_id', title: 'PID',width:350}
                    , {field: 'good_id', title: '商品id', width: 140}
                    , {field: 'order_id', title: '订单id',width:180}
                    , {field: 'payment_amount', title: '金额',width:100}
                    , {field: 'click_id', title: 'c_id',width:200}
                    , {field: 'click_time', title: '下单时间',width:260,templet: function (d) {
                            return layui.util.toDateString(d.order_time * 1000) + '|' + d.order_time;
                        }}
                    , {field: 'order_pay_click_time', title: '完成时间(购买用户确认收货时间)',width:170,templet: function (d) {
                            return layui.util.toDateString(d.finish_time * 1000);
                        }}
                    , {field: 'c_status', title: 'clickId匹配', width: 100,templet: function (d) {
                            if (d.c_status == 1){
                                return  "<span style='color:green'}>已匹配</span>"
                            }else{
                                return  "<span style='color:red'}>未匹配</span>"
                            }
                        }}
                    , {field: 'status', title: '线索上报', width: 100,templet: function (d) {
                            if (d.status == 1){
                                return  "<span style='color:green'}>已上报</span>"
                            }else{
                                return  "<span style='color:red'}>未上报</span>"
                            }
                        }}
                    , {fixed: 'right', title: '操作', width: 110, align: 'center', toolbar: '#options'}
                ]]
            });

            $('#search').click(function () {
                var starttime = $('#start_time').val();
                var endtime   = $('#end_time').val();
                var orderstarttime = $('#order_start_time').val();
                var orderendtime   = $('#order_end_time').val();
                var status    = $('#status').val();
                var pid    = $('#pid').val();
                dataTable.reload({
                    where: {
                        starttime: starttime,
                        endtime: endtime,
                        orderstarttime: orderstarttime,
                        orderendtime: orderendtime,
                        status: status,
                        pid: pid,
                    },
                    page: {curr: 1}
                });
            });


            table.on('tool(dataTable)', function (obj) {
                var data  = obj.data;
                var event = obj.event;
                if (event === 'detail') {

                    layer.open({
                        type: 2,
                        title: '订单详情',
                        closeBtn: 0,
                        shadeClose: true,
                        area: ['600px', '530px'],       //area: ['380px', '90%']
                        content: '/admin/statistics/orderDetail/' + data.id
                    });

                    // location.href = '/admin/statistics/orderDetail/' + data.id;
                }
            });

            laydate.render({
                elem: '#order_start_time' //指定元素
                ,format: 'yyyy-MM-dd'
                ,trigger: 'click'
            });

            laydate.render({
                elem: '#order_end_time' //指定元素
                ,format: 'yyyy-MM-dd'
                ,trigger: 'click'
            });

        });

    </script>
@endsection

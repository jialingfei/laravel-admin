<script>
    layui.use(['layer', 'table', 'form'], function () {
        var table   = layui.table;
        var form    = layui.form;
        var laydate = layui.laydate;

        var dataTable = table.render({
            elem: '#dataTable'
            , height: 'full-200'
            , url: "{{ route('admin.statistics.tbOrder') }}"
            , page: true
            , even: true//开启隔行背景颜色
            , limit: 20
            , cols: [[
                {field: 'id', title: 'ID', width: 80}
                , {field: 'pid', title: 'PID',width:350}
                , {field: 'app_account', title: '所属微博', width: 240}
                , {field: 'account_name', title: '微博名称', width: 150}
                //, {field: 'app_number', title: '微博UID', width: 140}
                , {field: 'good_id', title: '商品id', width: 140}
                , {field: 'order_id', title: '订单id',width:180}
                , {field: 'payment_amount', title: '金额',width:100}
                , {field: 'click_id', title: 'c_id',width:200}
                , {field: 'click_time', title: '订单点击时间',width:260,templet: function (d) {
                        return layui.util.toDateString(d.click_time * 1000) + '|' + d.click_time;
                    }}
                //, {field: 'order_create_time', title: '订单创建时间',width:170,templet: function (d) {
                //        return layui.util.toDateString(d.order_create_time * 1000);
                //    }}
                , {field: 'order_pay_click_time', title: '订单付款时间',width:170,templet: function (d) {
                    if (d.order_pay_click_time == 0){
                        return '';
                    }
                    return layui.util.toDateString(d.order_pay_click_time * 1000);
                }}
                , {field: 'order_status', title: '订单状态',width:200}
                , {field: 'tb_order_type', title: '订单类型',width:170,templet: function (d) {
                    switch (d.tb_order_type){
                        case 0:
                            return "<span style='color:#656D78'>普通订单</span>";
                            break;
                        case 1:
                            return "<span style='color:#48CFAD'>定金订单</span>";
                            break;
                        case 2:
                            return "<span style='color:#AC92EC'>定金+尾款订单</span>";
                            break;
                    }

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
                //, {field: 'created_at', title: '创建时间',width:170}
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
        //信息框
        var active = {
            yihuo: function(){
                //墨绿深蓝风
                layer.alert(
                    "1.只有从微博`广告流量`点击购买才可上报成功并在粉丝通展示<br>" +
                    "2.匹配c_id如果为`999_reallog_mark_ad`开头代表为`自然流量`点击购买(比如用户点广告头像。进个人主页再点博文链接跳转),上报可以成功但是粉丝通不会展示<br>" +
                    "3.匹配c_id如果为`1_reallog_mark_ad%3A8%7C13_1594205155058021382113000008835140`，为粉丝通二维码预览下单，上报不成功<br>" +
                    "4.目前超粉对1元以下的行为回传会做过滤"
                    ,
                    {
                        skin: 'layui-layer-molv'
                        ,closeBtn: 0
                    });
            }
        }
        $('#yihuo').on('click', function(){
            var type = 'yihuo';
            active[type] && active[type].call(this);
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

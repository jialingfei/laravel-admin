<script>
    layui.use(['layer', 'table', 'form'], function () {
        var table   = layui.table;
        var form    = layui.form;
        var laydate = layui.laydate;

        var dataTable = table.render({
            elem: '#dataTable'
            , height: 'full-200'
            , url: "{{ route('admin.statistics.wbTrack') }}"
            , page: true
            , even: true//开启隔行背景颜色
            , limit: 20
            , cols: [[
                {field: 'id', title: 'ID', width: 80}
                , {field: 'order_list_id', title: '订单表id'}
                , {field: 'order_id', title: '订单id'}
                , {field: 'click_time', title: '订单点击时间',templet: function (d) {
                        return layui.util.toDateString(d.click_time * 1000) + '|' + d.click_time;
                    }}

                , {field: 'remark', title: '备注'}
                , {field: 'status', title: '状态', width: 110,templet: function (d) {
                    if (d.status == 1){
                        return  "<span style='color:green'}>上报成功</span>"
                    }else{
                        return  "<span style='color:red'}>上报失败</span>"
                    }
                    }}
                , {field: 'created_at', title: '创建时间'}
            ]]
        });

        $('#search').click(function () {
            var starttime = $('#start_time').val();
            var endtime   = $('#end_time').val();
            var status    = $('#status').val();
            dataTable.reload({
                where: {
                    starttime: starttime,
                    endtime: endtime,
                    status: status
                },
                page: {curr: 1}
            });
        });
    });
</script>

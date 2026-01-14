<script>
    layui.use(['layer', 'table', 'form'], function () {
        var table   = layui.table;
        var form    = layui.form;
        var laydate = layui.laydate;

        var dataTable = table.render({
            elem: '#dataTable'
            , height: 'full-200'
            , url: "{{ route('admin.statistics.wbClickId') }}"
            , page: true
            , even: true//开启隔行背景颜色
            , limit: 20
            , cols: [[
                {field: 'id', title: 'ID', width: 80}
                //, {field: 'app_name', title: '应用名称',width: 170}
                , {field: 'app_account', title: '账号',width: 200}
                , {field: 'account_name', title: '名称',width: 200}
                , {field: 'app_number', title: 'UID',width: 110}
                , {field: 'pid', title: 'PID',width: 350}
                , {field: 'good_id', title: '商品id', width: 140}
                , {field: 'click_time', title: '点击时间',width: 260,templet: function (d) {
                        return layui.util.toDateString(d.click_time * 1000) + '|' + d.click_time;
                    }}
                , {field: 'click_id', title: 'CLICKID',width: 150}
                , {field: 'status', title: '状态', width: 80,templet: function (d) {
                    if (d.status == 1){
                        return  "<span style='color:green'}>已匹配</span>"
                    }else{
                        return  "<span style='color:red'}>未匹配</span>"
                    }
                    }}
                , {field: 'is_track', title: '回传状态', width: 80,templet: function (d) {
                    if (d.is_track == 1){
                        return  "<span style='color:green'}>已回传</span>"
                    }else{
                        return  "<span style='color:red'}>未回传</span>"
                    }
                    }}
                , {field: 'created_at', title: '创建时间', width: 180}
            ]]
        });

        $('#search').click(function () {
            var starttime = $('#start_time').val();
            var endtime   = $('#end_time').val();
            var status    = $('#status').val();
            var good_id   = $('#good_id').val();
            var pid   = $('#pid').val();
            dataTable.reload({
                where: {
                    starttime: starttime,
                    endtime: endtime,
                    good_id: good_id,
                    status: status,
                    pid: pid,
                },
                page: {curr: 1}
            });
        });
    });
</script>

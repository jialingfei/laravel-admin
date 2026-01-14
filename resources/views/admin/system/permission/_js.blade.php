<script>
    layui.use(['layer', 'table', 'form', 'util'], function () {
        var table = layui.table;
        var form = layui.form;

        var dataTable = table.render({
            elem: '#dataTable'
            , url: '{{ route('admin.system.permission.data') }}'
            , page: false
            , cols: [[
                {field: 'id', title: 'ID', width: 80}
                , {field: 'sort', title: '排序', width: 80, edit:'text'}
                , {field: 'name', title: '节点名称', templet: function (d) {
                    var str = '\xa0';
                    return str.repeat((d.lev-1)*6)  + d.name;
                    }}
                , {field: 'path', title: '节点路径', width:'15%'}
                , {field: 'describe', title: '描述', width:'10%'}
                , {fixed: 'right', title: '操作', align: 'center', toolbar: '#options', width: '10%'}
            ]]
        });

        //修改排序
        table.on('edit(dataTable)', function(obj){
            var value = obj.value;   //得到修改后的值
            var id = obj.data.id;    //得到所在行所有键值
            $.post("{{ route('admin.system.permission.sort') }}", {id:id,sort:value}, function (result) {

                if (result.code === 0) {
                    dataTable.reload();
                }
                layer.msg(result.msg);
            });
        });
        //操作部分
        table.on('tool(dataTable)', function (obj) {
            var data = obj.data;
            var event = obj.event;
            if (event === 'edit') {
                location.href = '/admin/system/permission/editForm/' + data.id;
            } else {
                layer.confirm('确认删除吗？', function (index) {
                    $.post("{{ route('admin.system.permission.delete') }}", {_method: 'delete', id: data.id}, function (result) {
                        if (result.code === 0) {
                            dataTable.reload()
                        }
                        layer.close(index);
                        layer.msg(result.msg);
                    });
                });
            }
        });
    });
</script>

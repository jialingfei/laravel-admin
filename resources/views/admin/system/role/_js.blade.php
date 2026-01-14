<script>
    layui.use(['layer', 'table', 'form'], function () {
        var table = layui.table;
        var form = layui.form;

        var dataTable = table.render({
            elem: '#dataTable'
            , height: 500
            , url: "{{ route('admin.system.role.data') }}"
            , page: true
            , cols: [[
                {field: 'id', title: 'ID', width: 80, templet: '#auto'}
                , {field: 'name', title: '名称'}
                , {field: 'describe', title: '描述'}
                /*                , {field: 'status', title: '状态', width: 110, templet: '#statustpl'}*/
                , {fixed: 'right', title: '操作', width: 220, align: 'center', toolbar: '#options'}
            ]]
        });

        $('#search').click(function () {
            var name = $('#name').val();
            var status = $('status').val();
            dataTable.reload({
                where: {
                    name: name,
                    status: status
                },
                page: {curr: 1}
            });
        });

        $('#refresh').click(function () {
            var name = $('#name').val();
            var status = $('status').val();
            dataTable.reload({
                where: {
                    name: name,
                    status: status
                },
                page: {curr: 1}
            });
        });

        {{--form.on('checkbox(lock)', function (obj) {--}}
        {{--var id = this.value;--}}
        {{--$.post("{{ route('admin.system.role.status.set') }}", {id: id}, function (result) {--}}
        {{--if (result.code === '0') {--}}
        {{--dataTable.reload();--}}
        {{--}--}}
        {{--layer.msg(result.msg);--}}
        {{--});--}}
        {{--});--}}

        table.on('tool(dataTable)', function (obj) {
            var data = obj.data;
            var event = obj.event;
            if (event === 'edit') {
                location.href = '/admin/system/role/editForm/' + data.id;
                //console.log(data.id);
            }
        });

        //权限列表全选
        form.on('checkbox(allIn)', function (obj) {
            var check = obj.elem.checked;
            if (check == true) {
                $(".permission").prop("checked", true);
                form.render('checkbox');
            } else {
                $(".permission").prop("checked", false);
                form.render('checkbox');
            }
        });

        //权限二级全选
        form.on('checkbox(sonIn)', function (obj) {
            var check = obj.elem.checked;
            if (check == true) {
                $("input[id=" + $(this).val() + "]").each(function (i, ele) {
                    $(ele).prop("checked", true);
                });
                form.render('checkbox');
            } else {
                $("input[id=" + $(this).val() + "]").each(function (i, ele) {
                    $(ele).prop("checked", false);
                });
                form.render('checkbox');
            }
        });
    });
</script>
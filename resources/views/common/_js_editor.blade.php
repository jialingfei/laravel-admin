<script type="text/javascript">
    layui.use(['form', 'layedit'], function () {
        var form = layui.form
            , layer = layui.layer
            , layedit = layui.layedit
        //上传图片,必须放在 创建一个编辑器前面
        layedit.set({
            uploadImage: {
                url: '{{ route("editor.upload.image") }}' //接口url
                , type: 'post' //默认post
            }
        });
        //创建一个编辑器
        var editIndex = layedit.build('content', {
                height: 300,
            }
        );
        layui.use('form', function () {
            form.on('radio(presentation)', function (data) {
                var preemption_tele = $("#link");
                if (data.value == 1) {
                    preemption_tele.attr('style', 'display: none;');
                    $("#con").attr('style', 'display: block;');
                } else {
                    preemption_tele.attr('style', 'display: block;');
                    $("#con").attr('style', 'display: none;');
                }
            });
        });
    });
</script>
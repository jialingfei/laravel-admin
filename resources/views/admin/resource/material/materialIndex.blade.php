@extends('admin.base')
<style type="text/css">

    .layui-table-body .laytable-cell-1-0-2{
        height: 70px;
    }
    .layui-table-cell img {
        height: 100%;
        max-width: 80%;
    }
</style>
@section('content')
    <div class="layui-card layui-form">
        <div class="layui-card-header layuiadmin-card-header-auto">

            <div class="layui-inline">
                <label class="layui-form-label">名称：</label>
                <div class="layui-input-inline">
                    <input name="name" autocomplete="off" class="layui-input" id="name"/>
                </div>
            </div>
            <div class="layui-inline">
                <label class="layui-form-label">状态：</label>
                <div class="layui-input-inline" style="width:90px;">
                    <select name="materialStatus" id="materialStatus">
                        <option value="-1">全部</option>
                        <option value="1" selected>显示</option>
                        <option value="2">隐藏</option>
                    </select>
                </div>
            </div>
            <div class="layui-inline">
                <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
                <button class="layui-btn layui-btn-primary" id="refresh"/>刷新</button>
                <a class="layui-btn layui-btn-primary" href="{{ route('admin.resource.material.createForm') }}">添 加</a>
            </div>

        </div>
        <div class="layui-card-body">
            <table id="dataTable" lay-filter="dataTable"></table>
            <script type="text/html" id="status">
                @{{# if (d.status == 1) { }}
                <input type="checkbox" name="lock" value="@{{d.id}}" lay-text="显示|隐藏"  lay-skin="switch" lay-filter="switchTest" lay-event="status" @{{d.status == '1'  ? 'checked' : ''}}>
                @{{# }else if(d.status == 2){ }}
                <input type="checkbox" name="lock" value="@{{d.id}}" lay-text="显示|隐藏"  lay-skin="switch" lay-filter="switchTest" lay-event="status" @{{d.status == '1'  ? 'checked' : ''}}>

                @{{# } }}
            </script>
        </div>
    </div>
@endsection
@section('script')
    <script>
        layui.use(['layer', 'table', 'form'], function () {
            var table = layui.table;
            var layer = layui.layer;
            var laydate = layui.laydate;
            var form = layui.form;

            var name = $('#name').val();
            var materialStatus = $('#materialStatus').val();
            var dataTable = table.render({

                elem: '#dataTable'
                //, height: 1000
                , url: "{{ route('admin.resource.material.materialList') }}"
                , where: {materialStatus:materialStatus}
                , page: true
                , even: true//开启隔行背景颜色
                , cols: [[
                    {field: 'id', title: 'ID', width: 80}
                    , {field: 'name', title: '名称'}
                    , {field: 'img', title: '落地页图片' , align:'center'  , templet:function (d) { return '<img onmouseover="hoverOpenImg(this)" onmouseout="outImg(this)" src="'+d.img+'"/>'}}
                    , {field: 'create_name', title: '创建者'}
                    , {field: 'status', title: '状态', templet:"#status"}
                    , {field: 'created_at', title: '创建时间'}
                ]]
            });
            //搜索
            $('#search').click(function () {
                var name = $('#name').val();
                var materialStatus = $('#materialStatus').val();
                dataTable.reload({
                    where: {
                        name: name,
                        materialStatus: materialStatus,
                    },
                    page: {curr: 1}
                });
            });
            //刷新
            $('#refresh').click(function () {
                var name = $('#name').val();
                var materialStatus = $('#materialStatus').val();
                dataTable.reload({
                    where: {
                        name: name,
                        materialStatus: materialStatus
                    },
                    page: {curr: 1}
                });
            });
            //修改图片素材状态
            form.on('switch(switchTest)', function (obj) {
                var id = this.value;
                $.post("{{ route('admin.resource.material.status.set') }}", {id: id}, function (result) {
                    // if (result.code === 0) {
                    //     dataTable.reload();
                    // }
                    layer.msg(result.msg);
                    dataTable.reload();
                });
            });

        });
        // 悬浮展示图片
        function hoverOpenImg(_this){
            var img = "<img class='img_msg' src='"+$(_this).attr('src')+"' style='width:190px;'/>";
            layer.tips(img, _this,{
                tips:[1, 'rgba(41,41,41,.5)']
                ,area: ['220px']
                ,time:10000
            });
            //$(_this).attr('style','display:block!important');
        }
        //移出图片
        function outImg(_this){
            $(".layui-layer-tips").hide();
        }
    </script>

@endsection

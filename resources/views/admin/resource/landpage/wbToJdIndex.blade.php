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
                <label class="layui-form-label">key：</label>
                <div class="layui-input-inline">
                    <input name="key" autocomplete="off" class="layui-input" id="key"/>
                </div>
            </div>
            <div class="layui-inline">
                <label class="layui-form-label">名称：</label>
                <div class="layui-input-inline">
                    <input name="name" autocomplete="off" class="layui-input" id="name"/>
                </div>
            </div>
            <div class="layui-inline">
                <label class="layui-form-label">联盟id：</label>
                <div class="layui-input-inline">
                    <input name="union_id" autocomplete="off" class="layui-input" id="union_id"/>
                </div>
            </div>
            <div class="layui-inline">
                <label class="layui-form-label">商品id：</label>
                <div class="layui-input-inline">
                    <input name="good_id" autocomplete="off" class="layui-input" id="good_id"/>
                </div>
            </div>
            <div class="layui-inline">
                <label class="layui-form-label">上报微博：</label>
                <div class="layui-input-inline">
                    <select name="wb_app_id" id="wb_app_id" lay-search>
                        <option value=""></option>
                        @foreach($wbList as $value)
                            <option value="{{ $value['id'] }}">{{ $value['app_account'] }} -- {{ $value['account_name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="layui-inline">
                <button class="layui-btn layui-btn-primary" id="search"/>搜索</button>
                <button class="layui-btn layui-btn-primary" id="refresh"/>刷新</button>
                <a class="layui-btn layui-btn-primary" href="{{ route('admin.resource.wbToJdCreateForm') }}">添加转链</a>
                <a class="layui-btn layui-btn-primary" style="color:green" id="down">导出当前</a>
                <a class="layui-btn layui-btn-primary" href="{{ route('admin.resource.wbToJdKeyCreateForm') }}">添加联盟KEY</a>
            </div>

        </div>
        <div style="text-align:center"><span style="color: red;">没有落地页图片则直接跳转到京东</span> &nbsp;&nbsp;<span style="color:green">落地页链接和上报微博一一对应，不可同一个落地页链接投放两个微博账户！！</span></div>
        <div class="layui-card-body">
            <table id="dataTable" lay-filter="dataTable"></table>
            <script type="text/html" id="options">
                <div class="layui-btn-group">
                    <a class="layui-btn layui-btn-sm" lay-event="edit">编辑</a>
                    @if($is_role == 1)
                        <button class="layui-btn layui-btn-sm" lay-event="setLandCache">更新缓存</button>
                    @endif
                </div>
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

            var dataTable = table.render({
                elem: '#dataTable'
                //, height: 1000
                , url: "{{ route('admin.resource.wbToJdIndexList') }}"
                , page: true
                , even: true//开启隔行背景颜色
                , cols: [[
                    {field: 'key', title: 'key',width:310}
                    , {field: 'name', title: '名称',width:150}
                    , {field: 'img', title: '落地页图片' , align:'center' , width :160 , templet:function (d) {
                            if (d.img){
                                return '<img onmouseover="hoverOpenImg(this)" onmouseout="outImg(this)" src="'+d.img+'"/>'
                            }else{
                                return '';
                            }
                        }}
                    , {field: 'union_id', title: '联盟id',width: 150,style:"color:green"}
                    , {field: 'pid', title: 'pid',width: 150}
                    , {field: 'good_id', title: '商品id',width:150}
                    , {field: 'wb_app_name', title: '上报微博',width:200,style:"color:green"}
                    , {field: 'transfer_url', title: '落地页链接(投放使用)',width: 250,style:"color:green"}
                    , {field: 'create_name', title: '创建者',width: 120}
                    , {field: 'created_at', title: '创建时间',width: 200}
                    , {fixed: 'right',title: '操作', toolbar: '#options' ,width: 150, align: 'center'}
                ]]
                , done: function () {
                    $(".layui-table-main tr").each(function (index, val) {
                        $(".layui-table-fixed").each(function () {
                            $($(this).find(".layui-table-body tbody tr")[index]).height($(val).height());
                        });
                    });
                    $(".layui-table-header tr").each(function (index, val) {
                        $(".layui-table-fixed").each(function () {
                            $($(this).find(".layui-table-header thead tr")[index]).height($(val).height());
                        });
                    });

                }
            });
            //搜索
            $('#search').click(function () {
                var key = $('#key').val();
                var name = $('#name').val();
                var union_id = $('#union_id').val();
                var good_id = $('#good_id').val();
                var wb_app_id = $('#wb_app_id').val();
                dataTable.reload({
                    where: {
                        key: key,
                        name: name,
                        union_id: union_id,
                        good_id: good_id,
                        wb_app_id: wb_app_id
                    },
                    page: {curr: 1}
                });
            });
            //刷新
            $('#refresh').click(function () {
                var key = $('#key').val();
                var name = $('#name').val();
                var union_id = $('#union_id').val();
                var good_id = $('#good_id').val();
                var wb_app_id = $('#wb_app_id').val();
                dataTable.reload({
                    where: {
                        key: key,
                        name: name,
                        union_id: union_id,
                        good_id: good_id,
                        wb_app_id: wb_app_id,
                    },
                    page: {curr: 1}
                });
            });

            //导出
            $('#down').click(function () {
                var key = $('#key').val();
                var name = $('#name').val();
                var union_id = $('#union_id').val();
                var good_id = $('#good_id').val();
                var wb_app_id = $('#wb_app_id').val();

                location.href = '/admin/resource/downWbToJdLandpage?key=' + key + '&name=' + name + '&union_id=' + union_id + '&good_id=' + good_id + '&wb_app_id=' + wb_app_id;
            });

            table.on('tool(dataTable)', function (obj) {
                var data = obj.data;
                var event = obj.event;
                if (event === 'edit') { //编辑
                    location.href = '/admin/resource/wbToJdEditForm/' + data.id;
                }
                if (event === 'setLandCache'){//更新缓存
                    $.ajax({
                        type:"get",
                        dataType:"json",
                        contentType:"application/json",
                        url: "{{ route('admin.resource.setWbToJdLandCache') }}",
                        data: {"id":data.id},
                        success: function (res) {
                            layer.msg(res.msg);
                        },
                        error: function (error) {
                            layer.msg(error.msg);
                        }
                    });
                }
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

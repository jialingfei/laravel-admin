@extends('admin.base')

<div class="layui-fluid">
    <div class="layui-row layui-col-space10">

</div>
</div>

@section('script')
    <script>
        layui.use(['layer', 'table', 'form'], function () {
            var table = layui.table;
            var form = layui.form;
            var layer = layui.layer;

            var active = {
                yihuo: function(){
                    //墨绿深蓝风
                    layer.alert(
                        "出现订单金额与上报金额不一致<br>" +
                        "1.为用户不是从广告流量点击，无法进行匹配上报<br>" +
                        "2.点击时间与支付时间超过14天",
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
        });
    </script>

@endsection

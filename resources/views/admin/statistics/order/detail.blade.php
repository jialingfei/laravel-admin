@extends('admin.base')

@section('content')

{{--<fieldset class="layui-elem-field layui-field-title" style="margin-top: 20px;">--}}
{{--    <legend><a href="/admin/statistics/orderIndex">订单列表</a>/订单详情</legend>--}}
{{--</fieldset>--}}

<div class="layui-bg-white" style="padding: 10px;">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md6">
            <div class="layui-panel">
                <div style="padding-left: 20px; font-size: 20px;">订单商品名称：{{$order->item_name}}</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">订单商品价格：{{$order->item_price}}元</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">订单点击时间：{{date('Y-m-d H:i:s',$order->click_time)}}</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">订单创建时间：{{date('Y-m-d H:i:s',$order->order_create_time)}}</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">订单付款时间：{{date('Y-m-d H:i:s',$order->order_pay_time)}}</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">订单付款金额：{{$order->payment_amount}}元</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">订单商品数量：{{$order->quantity_of_item}}</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">商品类目名称：{{$order->category}}</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">淘宝订单编号：{{$order->order_id}}</div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">
                    是否匹配clickId：
                    @if($order->c_status == 1)   <b style="color: green">已匹配</b>
                    @else   <b style="color: red">未匹配</b>
                    @endif
                </div>
                <div style="padding-left: 20px; padding-top: 10px; font-size: 20px;">
                    是否线索上报：
                    @if($order->status == 1)  <b style="color: green">已上报</b>
                    @else   <b style="color: red">未上报</b>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection


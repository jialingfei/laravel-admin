@extends('admin.base')

@section('content')
    <div class="layui-bg-white" style="padding: 10px;">
        <div class="layui-row layui-col-space15">
            <table class="layui-table">
                <colgroup>
                    <col width="100">
                    <col width="150">
                    <col>
                </colgroup>
                <thead>
                <tr>
                    <th>名称</th>
                    <th>数据</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>曝光量</td>
                    <td>{{ $wbReport->pv }}</td>
                </tr>
                <tr>
                    <td>千次曝光成本</td>
                    <td>{{ $wbReport->ecpm }}</td>
                </tr>
                <tr>
                    <td>消耗</td>
                    <td>{{ $wbReport->consume }}</td>
                </tr>
                <tr>
                    <td>互动数</td>
                    <td>{{ $wbReport->bhv }}</td>
                </tr>
                <tr>
                    <td>互动率</td>
                    <td>{{ $wbReport->ctr }}</td>
                </tr>
                <tr>
                    <td>单次互动成本</td>
                    <td>{{ $wbReport->acpe }}</td>
                </tr>
                <tr>
                    <td>导流数</td>
                    <td>{{ $wbReport->traffic_bhv }}</td>
                </tr>
                <tr>
                    <td>导流率</td>
                    <td>{{ $wbReport->traffic_bhv_rate }}</td>
                </tr>
                <tr>
                    <td>单次导流成本</td>
                    <td>{{ $wbReport->traffic_bhv_cost }}</td>
                </tr>
                <tr>
                    <td>应用转化数</td>
                    <td>{{ $wbReport->transform }}</td>
                </tr>
                <tr>
                    <td>应用转化成本</td>
                    <td>{{ $wbReport->transform_cost }}</td>
                </tr>
                <tr>
                    <td>激活数</td>
                    <td>{{ $wbReport->bhv_70000001 }}</td>
                </tr>
                <tr>
                    <td>单次激活成本</td>
                    <td>{{ $wbReport->bhv_70000001_cost }}</td>
                </tr>
                <tr>
                    <td>注册数</td>
                    <td>{{ $wbReport->bhv_70000004 }}</td>
                </tr>
                <tr>
                    <td>注册成本</td>
                    <td>{{ $wbReport->bhv_70000004_cost }}</td>
                </tr>
                <tr>
                    <td>首次付费</td>
                    <td>{{ $wbReport->first_time_pay }}</td>
                </tr>
                <tr>
                    <td>首次付费成本</td>
                    <td>{{ $wbReport->first_time_pay_cost }}</td>
                </tr>
                <tr>
                    <td>付费数</td>
                    <td>{{ $wbReport->bhv_70000005 }}</td>
                </tr>
                <tr>
                    <td>单次付费成本</td>
                    <td>{{ $wbReport->bhv_70000005_cost }}</td>
                </tr>
                <tr>
                    <td>首日付费金额</td>
                    <td>{{ $wbReport->tansfer_cost_firstday }}</td>
                </tr>
                <tr>
                    <td>七日付费金额</td>
                    <td>{{ $wbReport->tansfer_cost_sevenday }}</td>
                </tr>
                <tr>
                    <td>首日ROI</td>
                    <td>{{ $wbReport->tansfer_cost_firstday_roi }}</td>
                </tr>
                <tr>
                    <td>七日ROI</td>
                    <td>{{ $wbReport->tansfer_cost_sevenday_roi }}</td>
                </tr>
                <tr>
                    <td>下单购买数</td>
                    <td>{{ $wbReport->bhv_70000003 }}</td>
                </tr>
                <tr>
                    <td>下单购买成本</td>
                    <td>{{ $wbReport->bhv_70000003_cost }}</td>
                </tr>
                <tr>
                    <td>次日留存</td>
                    <td>{{ $wbReport->bhv_70000006 }}</td>
                </tr>
                <tr>
                    <td>次日留存成本</td>
                    <td>{{ $wbReport->bhv_70000006_cost }}</td>
                </tr>
                <tr>
                    <td>下载完成数</td>
                    <td>{{ $wbReport->bhv_70000002 }}</td>
                </tr>
                <tr>
                    <td>下载完成成本</td>
                    <td>{{ $wbReport->bhv_70000002_cost }}</td>
                </tr>
                <tr>
                    <td>落地页转化数</td>
                    <td>{{ $wbReport->landpage_transform }}</td>
                </tr>
                <tr>
                    <td>落地页转化成本</td>
                    <td>{{ $wbReport->landpage_transform_cost }}</td>
                </tr>
                <tr>
                    <td>预约转化数</td>
                    <td>{{ $wbReport->booking_transform }}</td>
                </tr>
                <tr>
                    <td>预约转化成本</td>
                    <td>{{ $wbReport->booking_transform_cost }}</td>
                </tr>
                <tr>
                    <td>表单提交数</td>
                    <td>{{ $wbReport->bhv_71000001 }}</td>
                </tr>
                <tr>
                    <td>表单提交成本</td>
                    <td>{{ $wbReport->bhv_71000001_cost }}</td>
                </tr>
                <tr>
                    <td>落地页自然量</td>
                    <td>{{ $wbReport->nat_71000009 }}</td>
                </tr>
                <tr>
                    <td>电话拨打</td>
                    <td>{{ $wbReport->bhv_71000002 }}</td>
                </tr>
                <tr>
                    <td>有效咨询</td>
                    <td>{{ $wbReport->bhv_71000003 }}</td>
                </tr>
                <tr>
                    <td>微信复制</td>
                    <td>{{ $wbReport->bhv_71000004 }}</td>
                </tr>
                <tr>
                    <td>商品购买</td>
                    <td>{{ $wbReport->bhv_71000007 }}</td>
                </tr>
                <tr>
                    <td>按钮点</td>
                    <td> {{ $wbReport->push_button }}</td>
                </tr>
                <tr>
                    <td>落地页访问次数</td>
                    <td>{{ $wbReport->bhv_71000005 }}</td>
                </tr>
                <tr>
                    <td>完件</td>
                    <td>{{ $wbReport->bhv_71000024 }}</td>
                </tr>
                <tr>
                    <td>授信</td>
                    <td>{{ $wbReport->bhv_71000025 }}</td>
                </tr>
                <tr>
                    <td>放款</td>
                    <td>{{ $wbReport->bhv_71000026 }}</td>
                </tr>
                <tr>
                    <td>已联系有意向</td>
                    <td>{{ $wbReport->bhv_71000027 }}</td>
                </tr>
                <tr>
                    <td>体验</td>
                    <td>{{ $wbReport->bhv_71000029 }}</td>
                </tr>
                <tr>
                    <td>成交</td>
                    <td>{{ $wbReport->bhv_71000030 }}</td>
                </tr>
                <tr>
                    <td>付款订单商品数</td>
                    <td>{{ $wbReport->bhv_71000028 }}</td>
                </tr>
                <tr>
                    <td>商品订单GMV</td>
                    <td>{{ $wbReport->bhv_71000028_gmv }}</td>
                </tr>
                <tr>
                    <td>商品订单ROI</td>
                    <td>{{ $wbReport->bhv_71000028_roi }}</td>
                </tr>
                <tr>
                    <td>付款订单数</td>
                    <td>{{ $wbReport->bhv_71000028_order }}</td>
                </tr>
                <tr>
                    <td>付款订单成本</td>
                    <td>{{ $wbReport->bhv_71000028_order_cost }}</td>
                </tr>
                <tr>
                    <td>私信咨询</td>
                    <td>{{ $wbReport->bhv_71000018 }}</td>
                </tr>
                <tr>
                    <td>私信咨询转化成本</td>
                    <td>{{ $wbReport->bhv_71000018_cost }}</td>
                </tr>
                <tr>
                    <td>微信转化微信关注数</td>
                    <td>{{ $wbReport->bhv_71000016 }}</td>
                </tr>
                <tr>
                    <td>微信关注成本</td>
                    <td>{{ $wbReport->bhv_71000016_cost }}</td>
                </tr>
                <tr>
                    <td>微信付费数</td>
                    <td>{{ $wbReport->bhv_71000017 }}</td>
                </tr>
                <tr>
                    <td>微信付费成本</td>
                    <td>{{ $wbReport->bhv_71000017_cost }}</td>
                </tr>
                <tr>
                    <td>微信付费金</td>
                    <td>{{ $wbReport->wechat_cost }}</td>
                </tr>
                <tr>
                    <td>社交互动数</td>
                    <td>{{ $wbReport->social_bhv }}</td>
                </tr>
                <tr>
                    <td>社交互动率</td>
                    <td>{{ $wbReport->social_bhv_rate }}</td>
                </tr>
                <tr>
                    <td>单次社交互动成本</td>
                    <td>{{ $wbReport->social_bhv_cost }}</td>
                </tr>
                <tr>
                    <td>转发</td>
                    <td>{{ $wbReport->bhv_14000003 }}</td>
                </tr>
                <tr>
                    <td>评论</td>
                    <td>{{ $wbReport->bhv_14000005 }}</td>
                </tr>
                <tr>
                    <td>点赞</td>
                    <td>{{ $wbReport->bhv_14000098 }}</td>
                </tr>
                <tr>
                    <td>收藏</td>
                    <td>{{ $wbReport->bhv_14000045 }}</td>
                </tr>
                <tr>
                    <td>头像点击</td>
                    <td>{{ $wbReport->bhv_21000001 }}</td>
                </tr>
                <tr>
                    <td>昵称点击</td>
                    <td>{{ $wbReport->bhv_21000002 }}</td>
                </tr>
                <tr>
                    <td>点击</td>
                    <td>{{ $wbReport->bhv_21000003 }}</td>
                </tr>
                <tr>
                    <td>话题点击</td>
                    <td>{{ $wbReport->bhv_21000004 }}</td>
                </tr>
                <tr>
                    <td>加关注数</td>
                    <td>{{ $wbReport->bhv_14000008 }}</td>
                </tr>
                <tr>
                    <td>加关注率</td>
                    <td>{{ $wbReport->bhv_14000008_rate }}</td>
                </tr>
                <tr>
                    <td>加关注成本</td>
                    <td>{{ $wbReport->bhv_14000008_cost }}</td>
                </tr>
                <tr>
                    <td>总播放数</td>
                    <td>{{ $wbReport->total_play_cnt }}</td>
                </tr>
                <tr>
                    <td>有效播放数</td>
                    <td>{{ $wbReport->bhv_80000001 }}</td>
                </tr>
                <tr>
                    <td>有效播放成本</td>
                    <td>{{ $wbReport->bhv_80000001_cost }}</td>
                </tr>
                <tr>
                    <td>平均播放进度比例</td>
                    <td>{{ $wbReport->average_play_percentage }}</td>
                </tr>
                <tr>
                    <td>平均播放时长</td>
                    <td>{{ $wbReport->average_play_time }}</td>
                </tr>
                <tr>
                    <td>图片点击</td>
                    <td>{{ $wbReport->bhv_50000004 }}</td>
                </tr>
                <tr>
                    <td>点击进入正文页</td>
                    <td>{{ $wbReport->bhv_50000001 }}</td>
                </tr>
                <tr>
                    <td>置顶评论短链点</td>
                    <td>{{ $wbReport->bhv_14000015 }}</td>
                </tr>
                <tr>
                    <td>质量分</td>
                    <td>{{ $wbReport->qs }}</td>
                </tr>
                <tr>
                    <td>负面指数</td>
                    <td>{{ $wbReport->neg_index }}</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

@endsection

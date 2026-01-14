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
                    <td>时间</td>
                    <td>{{ $ucReport->date }}</td>
                </tr>
                <tr>
                    <td>账户</td>
                    <td>{{ $ucReport->account_name }}</td>
                </tr>
                <tr>
                    <td>账户id</td>
                    <td>{{ $ucReport->account_id }}</td>
                </tr>
                <tr>
                    <td>展现</td>
                    <td>{{ $ucReport->srch }}</td>
                </tr>
                <tr>
                    <td>点击数</td>
                    <td>{{ $ucReport->click }}</td>
                </tr>
                <tr>
                    <td>消耗</td>
                    <td>{{ $ucReport->consume }}</td>
                </tr>
                <tr>
                    <td>点击率</td>
                    <td>{{ $ucReport->ctr }}</td>
                </tr>
                <tr>
                    <td>点击均价</td>
                    <td>{{ $ucReport->acp }}</td>
                </tr>
                <tr>
                    <td>千次展现均价</td>
                    <td>{{ $ucReport->cpm }}</td>
                </tr>
                <tr>
                    <td>转化类型</td>
                    <td>{{ $ucReport->bindingTrackType }}</td>
                </tr>
                <tr>
                    <td>转化数（回传时间）</td>
                    <td>{{ $ucReport->bindingConversion }}</td>
                </tr>
                <tr>
                    <td>转化率（回传时间）</td>
                    <td>{{ $ucReport->bindingCvr }}</td>
                </tr>
                <tr>
                    <td>转化成本（回传时间）</td>
                    <td>{{ $ucReport->bindingCpa }}</td>
                </tr>
                <tr>
                    <td>转化数（点击时间）</td>
                    <td>{{ $ucReport->bindingClickConversion }}</td>
                </tr>
                <tr>
                    <td>转化率（点击时间）</td>
                    <td>{{ $ucReport->bindingClickCvr }}</td>
                </tr>
                <tr>
                    <td>转化成本（点击时间）</td>
                    <td>{{ $ucReport->bindingClickCpa }}</td>
                </tr>
                <tr>
                    <td>深度转化类型</td>
                    <td>{{ $ucReport->deepBindingTrackType }}</td>
                </tr>
                <tr>
                    <td>深度转化数（回传时间）</td>
                    <td>{{ $ucReport->deepBindingConversion }}</td>
                </tr>
                <tr>
                    <td>深度转化率（回传时间）</td>
                    <td>{{ $ucReport->deepBindingCvr }}</td>
                </tr>
                <tr>
                    <td>深度转化成本（回传时间）</td>
                    <td>{{ $ucReport->deepBindingCpa }}</td>
                </tr>
                <tr>
                    <td>深度转化数（点击时间）</td>
                    <td>{{ $ucReport->deepBindingClickConversion }}</td>
                </tr>
                <tr>
                    <td>深度转化率（点击时间）</td>
                    <td>{{ $ucReport->deepBindingClickCvr }}</td>
                </tr>
                <tr>
                    <td>深度转化成本（点击时间）</td>
                    <td>{{ $ucReport->deepBindingClickCpa }}</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

@endsection

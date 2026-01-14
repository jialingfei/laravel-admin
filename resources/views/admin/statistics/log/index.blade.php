@extends('admin.base')

@section('content')
<div class="layui-bg-white" style="padding: 10px;">
    <div class="layui-row layui-col-space15">
        <table class="layui-table">
            <colgroup>
                <col width="50%">
                <col width="50%">
            </colgroup>
            <thead>
            <tr>
                <th>日志</th>
                <th>操作</th>
            </tr>
            </thead>
            <tbody>
            @foreach($paths as $key => $value)
            <tr>
                <td>{{ $value['name'] }}</a></td>
                <td><a href="/admin/statistics/getLogDetail?url={{ $value['url'] }}" target="_blank">查看</a></td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>

</div>
@endsection

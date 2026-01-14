@extends('admin.base')

<style>
    .layui-form .layui-form-label {
        width: 120px;
    }
    .layui-form .layui-form-item .layui-input-inline {
        width: 350px;
    }
</style>
@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>编辑落地页转链</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.edit') }}" method="post">
                {{csrf_field()}}
                <div class="layui-form-item">
                    <span style="color:red">只允许修改图片&&落地页跳转方式</span>
                </div>
                <input type="hidden" name="id" value="{{ $info['id'] }}">
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>name:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="name" value="{{ $info['name'] }}" disabled lay-verify="required" placeholder="名称（用于区分）" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>落地页图片id:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="img_id" autocomplete="off" value="{{ $info['img_id'] }}"  placeholder="落地页素材列表->id； 为空时直接跳淘宝" class="layui-input">
                    </div>
                </div>
                @if($info['img_id'] != 0)
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>原图片:</label>
                    <div class="layui-input-inline">
                        <img src="{{ $info['img'] }}" width="200px" height="400px">
                    </div>
                </div>
                @endif
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>pid:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="pid" value="{{ $info['pid'] }}"  {{ $is_role == 1 ? '': 'disabled' }} lay-verify="required" placeholder="pid" class="layui-input">
                    </div>
                </div>
{{--                <div class="layui-form-item">--}}
{{--                    <label for="" class="layui-form-label"><span style="color: red;">*</span>商品id:</label>--}}
{{--                    <div class="layui-input-inline">--}}
{{--                        <input type="text" name="good_id" value="{{ $info['good_id'] }}" disabled lay-verify="required" placeholder="商品id" class="layui-input">--}}
{{--                    </div>--}}
{{--                </div>--}}
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>落地页跳转方式:</label>
                    <div class="layui-input-block">
                        <input type="radio" name="skip" value="0" lay-filter="skip" title="点击跳转" {{ $info['skip'] == 0 ? 'checked' : '' }}>
{{--                        <input type="radio" name="skip" value="1" lay-filter="skip" title="自动跳转" {{ $info['skip'] == 1 ? 'checked' : '' }}>--}}

                        <input type="text" name="skip_time"  id="skip_time" style="width:180px;{{ $info['skip'] == 0 ? 'display:none;' : '' }}"  autocomplete="off" value="{{ $info['skip_time'] }}" placeholder="自动跳转时间:秒" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>上报微博:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="wb_app_name" value="{{ $info['wb_app_name'] }}" disabled lay-verify="required" placeholder="上报微博账号" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>监测链接:</label>
                    <div class="layui-input-inline">
                        <textarea name="link" cols="100" rows="5" placeholder="监测链接" {{ $is_role == 1 ? '': 'disabled' }} >{{ $info['link'] }}</textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
                        <a class="layui-btn" href="{{route('admin.resource.index')}}">返 回</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
@section('script')
    <script type="text/javascript">
        //js代码
        layui.use(['form' ], function () {
            var form = layui.form;

            //监听多选框点击事件  主要是通过 lay-filter="skip"  来监听
            form.on('radio(skip)', function (data) {
                var value = data.value;
                if (value == 1){
                    $("#skip_time").css("display",'')
                }else{
                    $("#skip_time").css("display",'none')
                }
            });
        })
    </script>
@endsection

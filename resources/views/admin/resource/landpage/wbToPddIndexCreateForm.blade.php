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
            <h2>添加微博-拼多多落地页转链</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.wbToPddIndexCreate') }}" method="post">
                {{csrf_field()}}

                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>名称:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="name" autocomplete="off" value="" lay-verify="required" placeholder="名称（用于区分）" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>落地页图片id:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="img_id" autocomplete="off" value=""  placeholder="落地页素材列表->id； 为空时直接跳淘宝" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>pid:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="pid" autocomplete="off" value="" lay-verify="required|pid" placeholder="pid 格式: 1111_2222" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>商品sign:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="good_sign" autocomplete="off" value="" lay-verify="required" placeholder="商品sign" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>落地页跳转方式:</label>
                    <div class="layui-input-block">
                        <input type="radio" name="skip" value="0" lay-filter="skip" title="点击跳转" checked>
                        <input type="radio" name="skip" value="1" lay-filter="skip" title="自动跳转">
                        <input type="text" name="skip_time"  id="skip_time" style="width:180px;display: none;" autocomplete="off" value="" placeholder="自动跳转时间:秒" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>上报微博:</label>
                    <div class="layui-input-inline">
                        <select name="wb_app_name" id="wb_app_name" lay-search>
                            <option value=""></option>
                            @foreach($wbList as $value)
                                <option value="{{ $value['app_account'] }}">{{ $value['app_account'] }} -- {{ $value['account_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>拼多多授权id:</label>
                    <div class="layui-input-inline">
                        <select name="pdd_app_id" id="wb_app_name" lay-search>
                            <option value=""></option>
                            @foreach($pddList as $value)
                                <option value="{{ $value['auth_id'] }}">{{ $value['auth_id'] }} -- {{ $value['auth_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
                        <a class="layui-btn" href="{{route('admin.resource.wbToPddIndexList')}}">返 回</a>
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

            //自定义验证规则
            form.verify({
                pid: function(value){
                    if (!value.includes('mm_')){
                        return '必须是mm_开头，从淘宝联盟获取';
                    }
                },
                click_url: function(value){
                    if (!value.includes('https://s.click.taobao.com/')){
                        return "必须是https://s.click.taobao.com/开头，从淘宝联盟获取";
                    }
                }

            });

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

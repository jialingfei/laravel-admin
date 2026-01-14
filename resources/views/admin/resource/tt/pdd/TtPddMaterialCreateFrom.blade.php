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
            <h2>添加头条-拼多多落地页转链</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.tt.pdd.TtPddMaterialCreate') }}" method="post">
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
                        <input type="text" name="img_id" autocomplete="off" value=""  placeholder="落地页素材列表->id； 为空时直接跳拼多多" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>pid:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="pid" autocomplete="off" value="" lay-verify="required" placeholder="pid 格式: 1111_2222" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>主推商品id:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="good_id" autocomplete="off" id="z_goods_id" value="" lay-verify="required" placeholder="商品id" class="layui-input">
                    </div>
{{--                    <button type="button" class="layui-btn layui-btn-radius" id="button_goods_id">转化商品id</button>--}}
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>可能跳转商品id:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="skip_goods_id" autocomplete="off" id="skip_goods_id" value="" lay-verify="required" placeholder="可能跳转商品id(1,2,3)用英文,隔开" class="layui-input">
                    </div>
                </div>

                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>商品转链url:</label>
                    <div class="layui-input-inline">
                    <textarea type="text" name="mobile_url" autocomplete="off" id="mobile_url" value="" lay-verify="required" placeholder="商品转链url" class="layui-input"></textarea>
                    </div>
                </div>
{{--                <div class="layui-form-item">--}}
{{--                    <label for="" class="layui-form-label"><span style="color: red;">*</span>商品sign:</label>--}}
{{--                    <div class="layui-input-inline">--}}
{{--                        <input type="text" name="goods_sign" id="z_goods_sign" autocomplete="off" value="" lay-verify="required" placeholder="商品sign" class="layui-input">--}}
{{--                    </div>--}}
{{--                </div>--}}
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>落地页跳转方式:</label>
                    <div class="layui-input-block">
                        <input type="radio" name="skip" value="0" lay-filter="skip" title="点击跳转" checked>
                        <input type="radio" name="skip" value="1" lay-filter="skip" title="自动跳转">
                        <input type="text" name="skip_time"  id="skip_time" style="width:180px;display: none;" autocomplete="off" value="" placeholder="自动跳转时间:秒" class="layui-input">
                    </div>
                </div>
{{--                <div class="layui-form-item">--}}
{{--                    <label for="" class="layui-form-label"><span style="color: red;">*</span>拼多多授权id:</label>--}}
{{--                    <div class="layui-input-inline">--}}
{{--                        <select name="pdd_app_auth_id" id="pdd_app_id" lay-search>--}}
{{--                            <option value=""></option>--}}
{{--                            @foreach($pddList as $value)--}}
{{--                                <option value="{{ $value['auth_id'] }}">{{ $value['auth_id'] }} -- {{ $value['auth_name'] }}</option>--}}
{{--                            @endforeach--}}
{{--                        </select>--}}
{{--                    </div>--}}
{{--                </div>--}}
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
                        <a class="layui-btn" href="{{route('admin.resource.tt.pdd.TtPddMaterialIndex')}}">返 回</a>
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

            // //自定义验证规则
            // form.verify({
            //     pid: function(value){
            //         if (!value.includes('mm_')){
            //             return '必须是mm_开头，从淘宝联盟获取';
            //         }
            //     },
            //     click_url: function(value){
            //         if (!value.includes('https://s.click.taobao.com/')){
            //             return "必须是https://s.click.taobao.com/开头，从淘宝联盟获取";
            //         }
            //     }
            //
            // });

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
        //点击转化goods_sign
        $('#button_goods_id').click(function () {
            var goods_id = $("#z_goods_id").val();
            $.post("{{ route('admin.resource.tt.pdd.TtPddGoodsIdToSign') }}", {goods_id: goods_id}, function (result) {
                console.log(result);
                if (result.code === 0) {
                    $("#z_goods_sign").val(result.data.goods_sign);
                }

            });
        });
    </script>
@endsection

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
            <h2>编辑头条-拼多多落地页转链</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.tt.pdd.TtPddMaterialEdit') }}" method="post">
                {{csrf_field()}}
                <input type="hidden" name="id" value="{{$info['id']}}">
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>名称:</label>
                    <div class="layui-input-inline">
                        <input type="text"  autocomplete="off" value="{{$info['name']}}" lay-verify="required" placeholder="名称（用于区分）" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>落地页图片id:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="img_id" autocomplete="off" value="{{$info['img_id']}}"  placeholder="落地页素材列表->id； 为空时直接跳拼多多" class="layui-input">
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
                        <input type="text" autocomplete="off" disabled value="{{$info['pid']}}" lay-verify="required" placeholder="pid 格式: 1111_2222" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>商品id:</label>
                    <div class="layui-input-inline">
                        <input type="text" autocomplete="off" disabled value="{{$info['good_id']}}" lay-verify="required" placeholder="商品id" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>可能跳转商品id:</label>
                    <div class="layui-input-inline">
                        <input type="text" autocomplete="off" name="skip_goods_id" value="{{$info['skip_goods_id']}}" lay-verify="required" placeholder="可能跳转商品id" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>商品转链url:</label>
                    <div class="layui-input-inline">
                        <input type="text" autocomplete="off" disabled value="{{$info['mobile_url']}}" lay-verify="required" placeholder="商品转链url" class="layui-input">
                    </div>
                </div>
{{--                <div class="layui-form-item">--}}
{{--                    <label for="" class="layui-form-label"><span style="color: red;">*</span>商品sign:</label>--}}
{{--                    <div class="layui-input-inline">--}}
{{--                        <input type="text" autocomplete="off" disabled value="{{$info['goods_sign']}}" lay-verify="required" placeholder="商品sign" class="layui-input">--}}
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
{{--                        <input type="text" autocomplete="off" disabled value="{{$info['pdd_app_id']}}"  class="layui-input">--}}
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

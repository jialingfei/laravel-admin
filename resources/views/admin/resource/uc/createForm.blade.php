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
            <h2>添加uc账户</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.ucAccountCreate') }}" method="post">
                {{csrf_field()}}

                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>昵称/备注:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="nickname" autocomplete="off" value="" lay-verify="required" placeholder="昵称/备注（用于区分）" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>uc登陆账号:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="username" autocomplete="off" value=""  placeholder="uc登陆账号" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>uc登陆密码:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="password" autocomplete="off" value="" lay-verify="required" placeholder="puc登陆密码" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>token:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="token" autocomplete="off" value="" lay-verify="required" placeholder="token" class="layui-input">
                    </div>
                </div>

                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
                        <a class="layui-btn" href="{{route('admin.resource.ucAccountIndex')}}">返 回</a>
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


        })
    </script>
@endsection

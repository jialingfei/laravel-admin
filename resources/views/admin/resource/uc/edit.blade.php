@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>编辑账户信息</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.ucAccountEdit') }}" method="post">
                {{csrf_field()}}

                <input type="hidden" name="id" value="{{ $info['id'] }}">
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>昵称/备注:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="nickname" value="{{ $info['nickname'] }}"  lay-verify="required" placeholder="昵称/备注（用于区分）" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>uc登陆账号:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="username" autocomplete="off" value="{{ $info['username'] }}"  placeholder="uc登陆账号" class="layui-input">
                    </div>
                </div>

                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>uc登陆密码:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="password" value="{{ $info['password'] }}"  class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>token:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="token" value="{{ $info['token'] }}"  lay-verify="required" placeholder="商品id" class="layui-input">
                    </div>
                </div>

                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
                        <a class="layui-btn" href="{{route('admin.resource.ucAccountEdit')}}">返 回</a>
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

        })
    </script>
@endsection

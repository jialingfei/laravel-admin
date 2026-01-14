@extends('admin.base')

@section('content')
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form"  lay-filter="test">
                <input type="hidden" name="wb_app_id" value="{{$wb_app_id}}"/>
                {{csrf_field()}}
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>投放产品</label>
                    <div class="layui-input-inline">
                        <textarea name="product" cols="50" lay-verify="required|click_url" rows="3" placeholder="投放产品">{{$weibo['product']}}</textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;"></span>淘宝联盟</label>
                    <div class="layui-input-inline" style="width:400px">
                        <select name="tb_auth_id" id="tb_auth_id" lay-search>
                            <option value=""></option>
                            @foreach($tbList as $value)
                                <option {{$weibo['tb_auth_id'] == $value['id'] ? 'selected' : ''}} value="{{ $value['id'] }}">{{ $value['auth_id'] }} -- {{ $value['auth_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label">群昵称</label>
                    <div class="layui-input-inline" style="width:300px">
                        <input type="text" name="group_name" autocomplete="off" value="{{$weibo['group_name']}}"  placeholder="群昵称" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label">粉丝通登录账号</label>
                    <div class="layui-input-inline" style="width:300px">
                        <input type="text" name="account" autocomplete="off" value="{{$weibo['account']}}"  placeholder="粉丝通登录账号" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label">粉丝通登录密码</label>
                    <div class="layui-input-inline" style="width:300px">
                        <input type="text" name="password" autocomplete="off" value="{{$weibo['password']}}"  placeholder="粉丝通登录密码" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label">代理名称</label>
                    <div class="layui-input-inline" style="width:300px">
                        <input type="text" name="agent" autocomplete="off" value="{{$weibo['agent']}}"  placeholder="代理名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label">是否在投</label>
                    <div class="layui-input-block">
                        <input type="radio" name="status" value="1" lay-filter="status" title="是" {{ $weibo['status'] == 1 ? 'checked' : '' }}>
                        <input type="radio" name="status" value="2" lay-filter="status" title="否" {{ $weibo['status'] == 2 ? 'checked' : '' }}>
                    </div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button  id="submit" class="layui-btn" >确 认</button>
                    </div>
                </div>

            </form>
        </div>
    </div>
@endsection

@section('script')
    <script>
        layui.use(['layer', 'table', 'form'], function () {
            var layer = layui.layer, $ = layui.jquery;

            $('#submit').click(function () {
                var str = $('.layui-form').serialize();
                $.ajax({
                    type:"get",
                    dataType:"json",
                    contentType:"application/json",
                    url: "{{ route('admin.resource.wb.wbInfoEdit') }}",
                    data: str,
                    success: function (res) {
                        layer.msg(res.msg);
                    },
                    error: function (error) {
                        layer.msg(error.msg);
                    }
                });
                return false;
            });

        });
    </script>

@endsection

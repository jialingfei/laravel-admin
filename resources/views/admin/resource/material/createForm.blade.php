@extends('admin.base')

<style>
    .layui-form .layui-form-label {
        width: 100px;
    }
</style>

@section('content')
    <div class="layui-card">
        <div class="layui-card-header layuiadmin-card-header-auto">
            <h2>添加落地页素材</h2>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" action="{{ route('admin.resource.material.create') }}" method="post">
                {{csrf_field()}}
                <input type="hidden" name="_token" class="tag_token" value="<?php echo csrf_token(); ?>">
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>name:</label>
                    <div class="layui-input-inline">
                        <input type="text" name="name" autocomplete="off" value="" lay-verify="required" placeholder="名称（用于区分）" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label for="" class="layui-form-label"><span style="color: red;">*</span>落地页图片:</label>
                    <div class="layui-input-inline">
                        <button type="button" name="img_upload" class="layui-btn btn_upload_img">
                            <i class="layui-icon"></i>上传图片  </button>
                            <img style="height: 220px;display: none;" class="layui-upload-img img-upload-view" src="">
                        <input type="hidden" class="img_value" name="img" value="">
                    </div>
                </div>

                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="submit" class="layui-btn" lay-submit="" lay-filter="formDemo">确 认</button>
                        <a class="layui-btn" href="{{route('admin.resource.materialIndex')}}">返 回</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
@section('script')
<script type="text/javascript">

    layui.use('upload', function(){
        var upload = layui.upload;
        var tag_token = $(".tag_token").val();
        //普通图片上传
        var uploadInst = upload.render({
            elem: '.btn_upload_img'
            ,type : 'images'
            ,exts: 'jpg|png|gif|jpeg' //设置一些后缀，用于演示前端验证和后端的验证
            //,auto:false //选择图片后是否直接上传
            //,accept:'images' //上传文件类型
            ,url: "{{ route('admin.resource.material.createImg') }}"
            ,data:{'_token':tag_token}
            ,before: function(obj){
                //预读本地文件示例，不支持ie8
                obj.preview(function(index, file, result){

                    $('.img-upload-view').attr('src', result); //图片链接（base64）
                    $(".img-upload-view").css("display",'');//图片显示
                });
            }
            ,done: function(res){
                //如果上传失败
                if(res.status == 1){
                    $('.img_value').attr('value', '/'+res.message);
                    return layer.msg('上传成功');
                }else{//上传成功
                    layer.msg(res.message);
                }
            }
            ,error: function(){
                //演示失败状态，并实现重传
                return layer.msg('上传失败,请重新上传');
            }
        });
    });

</script>
@endsection

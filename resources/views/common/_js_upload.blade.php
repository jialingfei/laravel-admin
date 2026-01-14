<style>
    #layui-upload-box li {
        width: 120px;
        height: 100px;
        float: left;
        position: relative;
        overflow: hidden;
        margin-right: 10px;
        border: 1px solid #ddd;
    }

    #layui-upload-box li img {
        width: 100%;
    }

    #layui-upload-box li p {
        width: 100%;
        height: 22px;
        font-size: 12px;
        position: absolute;
        left: 0;
        bottom: 0;
        line-height: 22px;
        text-align: center;
        color: #fff;
        background-color: #333;
        opacity: 0.6;
    }

    #layui-upload-box li i {
        display: block;
        width: 20px;
        height: 20px;
        position: absolute;
        text-align: center;
        top: 2px;
        right: 2px;
        z-index: 999;
        cursor: pointer;
    }

    /*
    组图
     */
    #layui-upload-box-multi li {
        width: 120px;
        height: 100px;
        float: left;
        position: relative;
        overflow: hidden;
        margin-right: 10px;
        border: 1px solid #ddd;
    }

    #layui-upload-box-multi li img {
        width: 100%;
    }

    #layui-upload-box-multi li p {
        width: 100%;
        height: 22px;
        font-size: 12px;
        position: absolute;
        left: 0;
        bottom: 0;
        line-height: 22px;
        text-align: center;
        color: #fff;
        background-color: #333;
        opacity: 0.6;
    }

    #layui-upload-box-multi li i {
        display: block;
        width: 20px;
        height: 20px;
        background: rgba(0,0,0,0.5);
        font-size: 12px;
        line-height: 20px;
        color: #fff;
        font-style: normal;
        position: absolute;
        text-align: center;
        top: 2px;
        right: 2px;
        z-index: 999;
        cursor: pointer;
    }
</style>
<script>

    //多图
    var multiImages = [];
    var multiImagesVal = $('.multiImage').val();
    if (multiImagesVal) {
        multiImages = multiImagesVal.split(',');
    }

    layui.use(['upload'], function () {
        //图片上传
        var upload = layui.upload;
        upload.render({
            elem: '#uploadPic'
            , url: '{{ route("upload.image") }}'
            , multiple: false
            , data: {"_token": "{{ csrf_token() }}"}
            , before: function (obj) {
                console.log(111);
                obj.preview(function (index, file, result) {
                    $('#layui-upload-box').html('<li><img src="' + result + '" /><p>上传中</p></li>');
                });
            }
            , done: function (res) {
                if (res.code == 0) {
                    console.log(res.url);
                    $('#thumb').val(res.url);
                    $('#layui-upload-box li p').text('上传成功');
                    return layer.msg(res.msg, {icon: 6});
                }
                return layer.msg(res.msg, {icon: 5});
            }
        });

        //视频上传
        var uploadVideo = layui.upload;
        uploadVideo.render({
            accept: 'file',
            elem: '#uploadVideo'
            , url: '{{ route("upload.video") }}'
            , multiple: false
            , data: {"_token": "{{ csrf_token() }}"}
            , before: function (obj) {
                obj.preview(function (index, file, result) {
                    $('#layui-upload-box-video').html('<li><p>上传中</p></li>');
                });
            }
            , done: function (res) {
                if (res.code == 0) {
                    $('#video_url').val(res.url);
                    $('#layui-upload-box-video li p').text('上传成功');
                    return layer.msg(res.msg, {icon: 6});
                }
                return layer.msg(res.msg, {icon: 5});
            }
        });

        //多图上传
        var uploadMultiImage = layui.upload;
        uploadMultiImage.render({
            elem: '#uploadMultiImage'
            , url: '{{ route("upload.image") }}'
            , multiple: true
            , before: function (obj) {
                //预读本地文件示例，不支持ie8
                obj.preview(function (index, file, result) {
                    $('#layui-upload-box-multi').append('<li onclick="delMultiImages(this)"><img src="'
                        + result + '" alt="' + file.name + '" title="点击删除" class="layui-upload-img" />' +
                        '<p>上传中</p></li>');
                });
            }
            , done: function (res) {
                if (res.code == 0) {
                    multiImages.push(res.url);
                    $('#layui-upload-box-multi li p').text('上传成功');
                    $('.multiImage').val(multiImages);
                } else {
                    //提示信息
                    return layer.msg(res.msg, {icon: 5});
                }
            }
        });

        function delMultiImages(this_img) {
            var subscript = $('#layui-upload-box-multi li').index(this_img.parent());
            this_img.parent('li').remove();
            multiImages.splice(subscript, 1);
            multiImages.sort();
            $('.multiImage').val(multiImages);
            if ($('#layui-upload-box-multi').length!=0) {
                var image2 = new Viewer(document.getElementById('layui-upload-box-multi'),{
                    navbar: false,
                    url: 'data-original',
                    show: function (){
                        image2.update();
                    }
                });
            }
            return true;
        }
    });
</script>
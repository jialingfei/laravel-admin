<!doctype html>
<html>
<title>授权回调</title>
<head>
    <meta charset="utf-8"/>
    <title></title>
    <style>
        .imgSuccess{
            width:60px;
            display: block;
            margin:0 auto;
        }
        span{
            display: inline-block;
            height:40px;
            width:100px;
            line-height: 40px;
            text-align: center;
            font-size: 14px;
            border-radius: 4px;
        }
        .cancel{
            color: #909399;
            background-color: #f4f4f5;
            border: 1px solid #d3d4d6;
        }
        .home{
            color: #409eff;
            background-color: #ecf5ff;
            border: 1px solid #b3d8ff;
        }
    </style>
</head>
<body>
<div>
    <img class="imgSuccess" src="/img/success.png">
    <p style="font-size: 26px;color:#67C23A;text-align: center;">
        @if($type == 1)
            淘宝
        @elseif($type == 2)
            京东
        @elseif($type == 3)
            拼多多
        @elseif($type ==4)
            淘宝联盟
        @endif

        授权成功
    </p>
{{--    <p style="width:254px;margin:0 auto;">--}}
{{--        <span class="cancel" style="margin-right:40px;cursor: pointer;" onclick="custom_close()" >关闭</span>--}}
{{--        <span class="home" style="cursor: pointer;">首页</span>--}}
{{--    </p>--}}
</div>
<script>
</script>
</body>
</html>
<script src="/js/jquery.min.js" ></script>
<script>
    function custom_close() {
        //window.open("www.baidu.com",'newindow','height=600,width=900,top=0,left=0,toolbar=no,menubar=no,scrollbars=no,resizable=no,location=no,status=no');
        // var userAgent = navigator.userAgent;
        // if (userAgent.indexOf("Firefox") != -1 || userAgent.indexOf("Chrome") != -1) {
        //     location.href = "about:blank";
        // } else {
        //     window.opener = null;
        //     window.open('', '_self');
        // }
        //window.close();
    }
</script>

<!doctype html>
<html>
<head>
    <meta charset="utf-8"/>
    <title></title>
</head>
<body>
<div></div>

<script>
    window.onload=function(){

        var jsUrlHelper = {
            getUrlParam : function(url, ref) {
                var str = "";

                // 如果不包括此参数
                if (url.indexOf(ref) == -1)
                    return "";
                str = url.substr(url.indexOf('?') + 1);
                arr = str.split('&');
                for (i in arr) {
                    var paired = arr[i].split('=');
                    if (paired[0] == ref) {
                        return paired[1];
                    }
                }
                return "";
            }
        };

        //var str = "https://click.palm-ad.cn/api/weibo/changePage?pid=mm_1_2_3&good_id=xxx&from=wb&wb_app_id=1&redirect=https://www.baidu.com?a=1&direct_sale=1&mark_id=123";
        //var str = "http://www.12_click.com/api/weibo/changePage?pid=mm_1_2_3&good_id=xxx&from=wb&wb_app_id=1&redirect=https://www.baidu.com?a=1&direct_sale=1&mark_id=123";

        var str = window.location.search;
        var pid = jsUrlHelper.getUrlParam(str,'pid');
        var good_id   = jsUrlHelper.getUrlParam(str,'good_id');
        var click_id  = jsUrlHelper.getUrlParam(str,'mark_id');
        var wb_app_id = jsUrlHelper.getUrlParam(str,'wb_app_id');

        var redirect = str.match(/redirect=(\S*)&mark_id/) ? str.match(/redirect=(\S*)&mark_id/)[1] : '';
        var url = '';
        if(redirect){
            url = redirect;
        }else{
            url = str.split("redirect=")[1];
        }

        executeWebAPI(
            "POST",                                      //请求方式
            '/api/weibo/getMarkId',                      //请求路径
            // 'https://click.palm-ad.cn/api/weibo/getMarkId',     //请求路径
            {pid:pid,good_id:good_id,click_id:click_id,wb_app_id:wb_app_id},        //携带的参数
            function (data) {  //响应成功
                console.log(data)
            },
            function (data) {  //响应失败
                console.log(data.message);
            },
            false);
        window.location.href = 'tbopen://m.taobao.com/tbopen/index.html?action=ali.open.nav&module=h5&h5Url=' + url;
    }



    this.executeWebAPI = function (requestType, requestUri, requestData, successCallback, errorCallback, isAsync) {
        var req = new XMLHttpRequest();
        if (isAsync == null) {
            isAsync = true;
        }
        req.open(requestType, encodeURI(requestUri), isAsync);
        req.setRequestHeader("Accept", "application/json");
        req.setRequestHeader("Content-Type", "application/json; charset=utf-8");
        req.setRequestHeader("OData-MaxVersion", "4.0");
        req.setRequestHeader("OData-Version", "4.0");
        req.setRequestHeader("Prefer", "odata.include-annotations=*");
        req.onreadystatechange = function () {
            if (this.readyState == 4 /* complete */) {
                req.onreadystatechange = null;
                if (this.status == 200) {
                    if (successCallback) {
                        successCallback(JSON.parse(this.responseText));
                    }
                }
                else if (this.status == 204) {
                    if (successCallback) {
                        successCallback(this.getResponseHeader("OData-EntityId"));
                    }
                }
                else {
                    var error = JSON.parse(this.response).error;
                    if (errorCallback) { errorCallback(error); }
                    else { Xrm.Utility.alertDialog(error.message); }
                }
            }
        };
        req.send(JSON.stringify(requestData));
    }
</script>
</body>
</html>

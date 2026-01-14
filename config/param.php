<?php

return [

    #项目缓存键名
    #wb_auth_token  cache/file类型

    #微博开发者应用信息
    'wb' => [
//        'app_id'        => '202206241084139100',              #测试
//        'app_secret'    => 'ea6d08116157e6de06b5f0078328959', #测试

//        'app_id'        => '202206308699219100',                #正式
//        'app_secret'    => 'fd4798bb326873858fe7c1fb533c81b',   #正式

//        'app_id'        => '202207017304696100',                #多多
//        'app_secret'    => 'a8ccaf97ee6a04ee17ffb0e29ba33cb',   #多多

        #'app_id'        => '202207064264592100',                #亦立
        #'app_secret'    => 'ea68844840494b10fd01461e32ae2c8',   #亦立


        'call_back_url' => 'https://click.palm-ad.cn/api/weibo/callBack',
        'pre_api_url'   => 'https://api.biz.weibo.com',          #接口域名

        'app_id' => '202206308699219100',
        'app_secret' => 'fd4798bb326873858fe7c1fb533c81b',
        'app_name' => '电商引流CID数据平台',
        'wb_id' => 31,# id之后统一授权到掌上<不包含本值>
    ],

    #淘宝配置
    'taobao' => [
         'tb_url' => "http://api.tbk.dingdanxia.com/tbk/order_list",#获取订单列表接口地址-即将下线
         'tb_order_url' => 'http://api.tbk.dingdanxia.com/tbk/order_details',#获取淘宝客订单地址
         'tb_turn_url' => "http://api.tbk.dingdanxia.com/tbk/id_privilege",#淘宝高佣转链地址接口
         'tb_get_info_url' => 'http://api.tbk.dingdanxia.com/user/get_info',#获取本平台用户信息
         'tb_get_info_token_url' => 'http://api.tbk.dingdanxia.com/user/get_access_token',#获取本平台用户授权信息
         'apikey' => "6GXa9kczGQxSpKbB5fwD54WF2RVNAnw7",#apikey

        'wy_order_url' => "http://api.vephp.com/orderdetails",#维易淘宝客订单
        'wy_apikey' => "V00006968Y01380019",
    ],

    #拼多多
    'pinduoduo' => [
        'client_id' => 121212,#暂时不用
        'client_secret' => 'eqweqweqweqweqweqwe',#暂时不用
        'pdd_query_order_list_url' => 'http://api.tbk.dingdanxia.com/pdd/orderlist',#拼多多订单列表
        'pdd_query_order_detail_url' => 'http://api.tbk.dingdanxia.com/pdd/order_detail',#拼多多订单详情
    ],

    #京东
    'jd' => [
        'jd_create_position_url' => 'http://api.tbk.dingdanxia.com/jd/create_position',#创建推广位
        'jd_query_position_url' => 'http://api.tbk.dingdanxia.com/jd/query_position',#获取推广位
        'jd_query_order_list_url' => 'http://api.tbk.dingdanxia.com/jd/order_details2',#获取京东订单
        'app_key' => 'af4fdb9c0bfb1c19991a85cff8407214',#未用
        'app_secret' => '68b3dcae10dc436c8c4d93b796293ba6',#未用
    ],

    #管理员配置
    'roles' => [
        1,3
    ],


    #UC开发者应用信息
    'uc' => [
        'pre_api_url'   => 'https://huichuan.uc.cn',          #接口域名
    ],

    #拼多多投放渠道
    'source' => [
        1 => '微博',
        2 => '阿里汇川',
        3 => '头条',
        4 => '快手',
    ],

    #快手开发者应用信息
    'ks' => [
        'pre_api_url'   => 'http://ad.partner.gifshow.com',   #接口域名
    ],

    #头条开发者应用信息
    'tt' => [
      'pre_api_url' => 'https://analytics.oceanengine.com' #上报域名
    ],
];

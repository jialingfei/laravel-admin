<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>邮件模板</title>
</head>

<body>
<div style="background: #F0F2F5; padding: 35px; font-size: 14px;">
    <div style="width: 750px; margin: 0 auto;  background-size: cover;">
        <div style="padding: 0 15px; padding-bottom: 20px;">

            <div style="background: #fff; padding: 0 15px; padding-bottom: 50px;">
                <div style="padding: 0 9px; display: flex; justify-content: space-between; align-items: center; padding-top: 10px; padding-bottom: 10px; border-bottom: 1px solid #DBDBDB;">

                </div>
                <div style="color: #41bf71; border: 1px solid #41BF71; background: #E0FFEC; padding: 14px 15px; display: flex; margin-top: 20px; margin-bottom: 30px;">
                    <div style="margin-left: 14px;">
                        <div style="font-size: 16px; font-weight: bold; margin-bottom: 5px;">授权到订单侠的淘宝联盟有即将到期，请前往订单侠控制台更新</div>
                        <div style="width: 600px; line-height: 24px;">
                            1.<a style="color: #006eff; text-decoration: none;" href="https://www.dingdanxia.com/service/pid" target="_blank" rel="noopener">登录订单侠控制台</a> 查看并联系客户登录淘宝联盟进行授权。
                        </div>
                        <div>
                            2.<a style="color: #006eff; text-decoration: none;" href="https://click.palm-ad.cn/admin" target="_blank" rel="noopener">登录管理项目平台</a>，点击 《账户管理->联盟授权订单侠列表》 找到对应联盟号点击更新即可
                        </div>
                    </div>
                </div>
                <div>
                    <div><span style="font-size: 16px; font-weight: bold; position: relative; top: -4px;">淘宝联盟授权即将到期信息</span></div>
                    <table style="width: 100%; border-spacing: 0px; border-collapse: collapse; border: none; margin-top: 20px;">
                        <tbody>
                        <tr style="height: 40px; background: #F6F6F6;">
                            <th style="border: 1px solid #DBDBDB; color: #666666; font-size: 14px; font-weight: normal; text-align: left; padding-left: 14px;">id</th>
                            <th style="border: 1px solid #DBDBDB; color: #666666; font-size: 14px; font-weight: normal; text-align: left; padding-left: 14px;">auth_id</th>
                            <th style="border: 1px solid #DBDBDB; color: #666666; font-size: 14px; font-weight: normal; text-align: left; padding-left: 14px;">名称</th>
                            <th style="border: 1px solid #DBDBDB; color: #666666; font-size: 14px; font-weight: normal; text-align: left; padding-left: 14px;">授权到期时间</th>
                        </tr>
                        @foreach($authList as $key => $value)
                            <tr style="height: 40px;">
                                <td style="border: 1px solid #DBDBDB; font-size: 14px; font-weight: normal; text-align: left; padding-left: 14px;">{{ $value->id }}</td>
                                <td style="border: 1px solid #DBDBDB; font-size: 14px; font-weight: normal; text-align: left; padding-left: 14px;">
                                    {{ $value->auth_id }}</td>
                                <td style="border: 1px solid #DBDBDB; font-size: 14px; font-weight: normal; text-align: left; padding-left: 14px;">{{ $value->auth_name }}</td>
                                <td style="border: 1px solid #DBDBDB; font-size: 14px; font-weight: normal; text-align: left; padding-left: 14px;">{{ date("Y-m-d H:i:s",$value->token_time) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>


                <div style="margin-top: 30px;"><span style="font-size: 14px; font-weight: bold;">温馨提示</span>
                    <div style="line-height: 24px; margin-top: 10px;">
                        <div>使用过程中如有任何问题，可联系技术人员。</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <table class="responsive-table" style="text-size-adjust: 100%; margin-top: 18px; border-collapse: collapse !important; width: 100%;" border="0" cellspacing="0" cellpadding="0">
        <tbody>

        <tr>
            <td style="font-size: 12px; -webkit-font-smoothing: subpixel-antialiased; text-size-adjust: 100%;" align="center" valign="top">
                <p style="line-height: 20.4px; text-size-adjust: 100%; font-family: 'Microsoft YaHei'!important; padding: 0px !important; margin: 0px !important; color: #7e8890 !important;"><span class="appleLinks">邮件由系统自动发送，请勿直接回复本邮件！</span></p>
            </td>
        </tr>
        </tbody>
    </table>
</div>
</body>

</html>

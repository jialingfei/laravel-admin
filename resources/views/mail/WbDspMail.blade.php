<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>微博DSP预警</title>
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
                        <div style="font-size: 16px; font-weight: bold; margin-bottom: 5px;">微博DSP预警</div>
                        <div style="width: 600px; line-height: 24px;">
                            场景id: {{ $wbDsp['psid'] }} 于 {{ $wbDsp['time'] }} 超时率为:{{ $wbDsp['overtime'] }}%，具体请前往 <a style="color: #006eff; text-decoration: none;" href="https://sspjssdk.palm-ad.cn/wax/index.html#/" target="_blank" rel="noopener">微博dsp</a> 查询详细，该邮件半小时内仅通知一次。
                        </div>

                    </div>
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

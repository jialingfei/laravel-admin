<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * 发送更新token信息邮件-订单侠
 * Class TokenMail
 * @package App\Mail
 */
class TokenMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

        return $this->subject("订单侠授权淘宝联盟到期提醒")
            ->to($this->data['toUser'])
            ->view("mail.TokenMail")->with('authList',$this->data['authList']);
    }
}

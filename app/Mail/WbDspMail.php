<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * 发送微博dsp预警
 * @package App\Mail
 */
class WbDspMail extends Mailable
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
        return $this->subject("微博DSP预警")
            ->to($this->data['toUser'])
            ->view("mail.WbDspMail")->with('wbDsp',$this->data['newData']);
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * อีเมลแจ้งอนุมัติการสมัครสมาชิก (MB-02, MB-24) — แทน views/admin/_mail_message.php + SendMailNotification()
 * ผู้ส่ง = MAIL_FROM_ADDRESS / MAIL_FROM_NAME ใน .env
 */
class MemberApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $fullName,
        public readonly string $username,
        public readonly ?string $loginUrl,
        public readonly bool $showInitialPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('admin/member.mail.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'admin.member.mail.approved');
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Services\MailService;
use PHPMailer\PHPMailer\Exception as MailerException;

/**
 * Kirim email resi lewat PHPMailer SMTP (dulu sendTrackingEmail() di admin/send-resi.php).
 * Password SMTP: config('passion.admin_smtp_password') (ADMIN_SMTP_PASSWORD), kalau kosong
 * config('passion.smtp.password') (SMTP_PASSWORD) — sama dengan versi lama.
 */
final readonly class SendTrackingEmail
{
    public function __construct(
        private MailService $mailService,
        private BuildShippingEmail $template,
    ) {}

    /**
     * @param array<string, mixed> $order
     * @throws MailerException kalau email gagal dikirim
     */
    public function handle(array $order, string $trackingNumber, string $courier, string $service): void
    {
        $adminPassword = (string) config('passion.admin_smtp_password', '');

        $mail = $this->mailService->createMailer(password: $adminPassword !== '' ? $adminPassword : null);
        // Pengirim harus akun SMTP yang login; balasan pembeli tetap ke email toko.
        $mail->setFrom((string) $this->mailService->smtpConfig()['from_email'], BuildShippingEmail::STORE_NAME);
        $mail->addAddress((string) $order['email'], (string) ($order['full_name'] ?? 'Customer'));
        $mail->addReplyTo(BuildShippingEmail::STORE_EMAIL, BuildShippingEmail::STORE_NAME);
        $mail->isHTML(true);
        $mail->Subject = $this->template->subject($order);
        $mail->Body = $this->template->html($order, $trackingNumber, $courier, $service);
        $mail->AltBody = $this->template->altBody($order, $trackingNumber, $courier, $service);
        $mail->send();
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Brand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Email kampanye ke pembeli + pendaftar newsletter (admin/campaign-email). (dulu includes/campaign_mail.php)
 * Tabel email_unsubscribes & newsletter_subscribers dijamin migrasi (campaignEnsureSchema() tidak diperlukan).
 */
final readonly class CampaignMailService
{
    /** Jumlah penerima per batch (dulu CAMPAIGN_BATCH_SIZE). */
    public const BATCH_SIZE = 20;

    private const NAME_PLACEHOLDER = '{{name}}';

    private const FALLBACK_NAME = 'there';

    public function __construct(
        private MailService $mail,
    ) {}

    /** Pembeli unik dari orders + pendaftar newsletter (email valid, belum berhenti berlangganan), urut stabil. */
    public function recipients(): array
    {
        $rows = DB::select(
            // Email dinormalkan dulu di subquery supaya lolos ONLY_FULL_GROUP_BY (mode strict Laravel); hasil sama dengan versi lama.
            "SELECT c.email, MAX(c.full_name) AS full_name
             FROM (
                 SELECT LOWER(TRIM(s.email)) COLLATE utf8mb4_unicode_ci AS email, s.full_name
                 FROM (SELECT email, full_name FROM orders UNION ALL SELECT email, '' AS full_name FROM newsletter_subscribers) s
             ) c
             LEFT JOIN email_unsubscribes u ON u.email = c.email
             WHERE u.email IS NULL AND c.email <> ''
             GROUP BY c.email
             ORDER BY c.email ASC"
        );

        return array_values(array_filter(
            array_map(static fn (object $r): array => (array) $r, $rows),
            static fn (array $r): bool => filter_var($r['email'], FILTER_VALIDATE_EMAIL) !== false
        ));
    }

    /** Token unsubscribe — rahasia sama dengan versi lama (SMTP password) supaya link lama tetap berlaku. */
    public function unsubscribeToken(string $email): string
    {
        return hash_hmac('sha256', strtolower($email), config('passion.smtp.password').'|unsubscribe');
    }

    /** Link berhenti berlangganan (tanpa .php; /unsubscribe.php lama dialihkan ke sini). */
    public function unsubscribeUrl(string $email): string
    {
        return rtrim(MailService::SITE_URL, '/').'/unsubscribe?email='.urlencode($email)
            .'&token='.$this->unsubscribeToken($email);
    }

    public function renderBody(string $message, string $name, string $unsubscribeUrl): string
    {
        $text = str_replace(self::NAME_PLACEHOLDER, $name, $message);
        $body = nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        $unsub = htmlspecialchars($unsubscribeUrl, ENT_QUOTES, 'UTF-8');

        return '<div style="font-family:Helvetica,Arial,sans-serif;color:#111;line-height:1.7;max-width:560px;margin:0 auto;padding:32px 20px;">'
            .$body
            .'<p style="margin-top:36px;padding-top:16px;border-top:1px solid #ddd;font-size:11px;color:#888;">'
            .'You receive this email because you ordered from '.htmlspecialchars(Brand::NAME, ENT_QUOTES, 'UTF-8').'. '
            .'<a href="'.$unsub.'" style="color:#888;">Unsubscribe</a></p></div>';
    }

    /**
     * Kirim satu batch penerima. Mengembalikan jumlah terkirim & daftar email yang gagal.
     *
     * @param  array<int, array{email: string, full_name: ?string}>  $recipients
     * @return array{sent: int, failed: string[]}
     */
    public function sendBatch(array $recipients, string $subject, string $message): array
    {
        $mail = $this->mail->createMailer(keepAlive: true);
        $mail->isHTML(true);
        $sent = 0;
        $failed = [];

        foreach ($recipients as $recipient) {
            $email = $recipient['email'];
            $name = trim((string) $recipient['full_name']) ?: self::FALLBACK_NAME;
            $unsubscribeUrl = $this->unsubscribeUrl($email);

            try {
                $mail->clearAddresses();
                $mail->clearCustomHeaders();
                $mail->addAddress($email, $name);
                $mail->addCustomHeader('List-Unsubscribe', '<'.$unsubscribeUrl.'>');
                $mail->Subject = $subject;
                $mail->Body = $this->renderBody($message, $name, $unsubscribeUrl);
                $mail->AltBody = strip_tags(str_replace(self::NAME_PLACEHOLDER, $name, $message))."\n\nUnsubscribe: ".$unsubscribeUrl;
                $mail->send();
                $sent++;
            } catch (Throwable $e) {
                Log::error('[campaign] '.$email.': '.$e->getMessage());
                $failed[] = $email;
            }
        }

        $mail->smtpClose();

        return ['sent' => $sent, 'failed' => $failed];
    }
}

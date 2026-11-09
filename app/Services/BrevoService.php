<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BrevoService
{
    /**
     * @param array<string, mixed> $params
     */
    public function sendTemplate(
        int $templateId,
        string $recipientEmail,
        array $params = [],
        ?string $recipientName = null
    ): void {
        $response = Http::acceptJson()
            ->withHeaders([
                'api-key' => config('services.brevo.api_key'),
                'content-type' => 'application/json',
            ])
            ->post('https://api.brevo.com/v3/smtp/email', [
                'to' => [
                    [
                        'email' => $recipientEmail,
                        ...(filled($recipientName) ? ['name' => $recipientName] : []),
                    ],
                ],
                'templateId' => $templateId,
                'params' => $params,
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Brevo template email sending failed: ' . $response->body()
            );
        }
    }
}

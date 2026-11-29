<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function sampleMidtransPayload(string $signatureKey): array
    {
        return [
            'order_id' => 'payment_notif_test_M199866060_c0b78354-94e0-477d-971f-8f6887e066be',
            'merchant_id' => 'M199866060',
            'transaction_id' => '513f1f01-c9da-474c-9fc9-d5c64364b709',
            'transaction_time' => '2023-11-15 18:45:13',
            'settlement_time' => '2023-11-15 22:45:13',
            'payment_type' => 'gopay',
            'transaction_status' => 'settlement',
            'status_message' => 'midtrans payment notification',
            'status_code' => '200',
            'gross_amount' => '105000.00',
            'currency' => 'IDR',
            'fraud_status' => 'accept',
            'signature_key' => $signatureKey,
        ];
    }

    public function test_invalid_signature_returns_403(): void
    {
        Config::set('midtrans.server_key', 'SB-Mid-server-test-api-key');
        Config::set('midtrans.signature_key', 'Mid-server-different-signature-key');

        $payload = $this->sampleMidtransPayload(
            'b847e5ce0a4421974e063d654e17ba236c4ddc9d885fa6459b2e8b92ac0a7d4ef1db7d98f764b7b91498ee25e9cac8114df2ee8ed13b43e8694e7c268ebccaaa'
        );

        $this->postJson('/api/webhooks/midtrans', $payload)
            ->assertStatus(403)
            ->assertJson([
                'status' => 'error',
                'message' => 'Invalid signature key',
            ]);
    }

    public function test_malformed_payload_returns_403_without_server_error(): void
    {
        Config::set('midtrans.server_key', 'SB-Mid-server-test-api-key');
        Config::set('midtrans.signature_key', '');

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => ['invalid'],
            'signature_key' => null,
        ])
            ->assertStatus(403)
            ->assertJson([
                'status' => 'error',
                'message' => 'Invalid signature key',
            ]);
    }

    public function test_valid_signature_using_dedicated_signature_key_returns_200_ignored(): void
    {
        $signatureKey = 'Mid-server-test-signature-secret-key';
        Config::set('midtrans.server_key', 'SB-Mid-server-test-api-key');
        Config::set('midtrans.signature_key', $signatureKey);

        $orderId = 'payment_notif_test_M199866060_c0b78354-94e0-477d-971f-8f6887e066be';
        $statusCode = '200';
        $grossAmount = '105000.00';
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $signatureKey);

        $this->postJson('/api/webhooks/midtrans', $this->sampleMidtransPayload($validSignature))
            ->assertStatus(200)
            ->assertJson([
                'status' => 'ignored',
                'order_id' => $orderId,
            ]);
    }

    public function test_falls_back_to_server_key_when_signature_key_is_unset(): void
    {
        $serverKey = 'SB-Mid-server-test-key-for-verification';
        Config::set('midtrans.server_key', $serverKey);
        Config::set('midtrans.signature_key', '');

        $orderId = 'payment_notif_test_M199866060_c0b78354-94e0-477d-971f-8f6887e066be';
        $validSignature = hash('sha512', $orderId . '200' . '105000.00' . $serverKey);

        $this->postJson('/api/webhooks/midtrans', $this->sampleMidtransPayload($validSignature))
            ->assertStatus(200)
            ->assertJson([
                'status' => 'ignored',
                'order_id' => $orderId,
            ]);
    }

    public function test_gross_amount_formatting_is_preserved_for_signature_verification(): void
    {
        $signatureKey = 'Mid-server-test-signature-secret-key';
        Config::set('midtrans.server_key', 'SB-Mid-server-test-api-key');
        Config::set('midtrans.signature_key', $signatureKey);

        $orderId = 'payment_notif_test_M199866060_c0b78354-94e0-477d-971f-8f6887e066be';
        // Signed with '105000' instead of '105000.00' should fail against payload's '105000.00'
        $wrongFormatSignature = hash('sha512', $orderId . '200' . '105000' . $signatureKey);

        $this->postJson('/api/webhooks/midtrans', $this->sampleMidtransPayload($wrongFormatSignature))
            ->assertStatus(403);
    }
}

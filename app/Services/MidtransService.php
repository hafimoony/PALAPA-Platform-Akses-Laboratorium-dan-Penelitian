<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    private string $baseUrl;
    private string $serverKey;

    public function __construct()
    {
        $isProd = (bool) config('services.midtrans.is_production', false);
        $this->baseUrl = $isProd
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
        $this->serverKey = (string) config('services.midtrans.server_key');
    }

    /**
     * Membuat transaksi ke Midtrans Core API (/v2/charge)
     */
    public function charge(string $orderId, int $grossAmount, $vendor, $user): array
    {
        if (empty($this->serverKey)) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi di .env.');
        }

        $code = strtoupper((string) $vendor->vendor_code);
        $type = strtolower((string) $vendor->vendor_type);

        $payload = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email'      => $user->email,
                'phone'      => $user->phone_number ?? '081234567890',
            ],
        ];

        // Mapping vendor PALAPA ke metode pembayaran Midtrans Core API
        if (in_array($type, ['qris_instant', 'ewallet'], true) || str_contains($code, 'QRIS')) {
            $payload['payment_type'] = 'qris';
            $payload['qris'] = ['acquirer' => 'gopay'];
        } elseif (str_contains($code, 'MANDIRI')) {
            $payload['payment_type'] = 'echannel';
            $payload['echannel'] = [
                'bill_info1' => 'Pembayaran PALAPA',
                'bill_info2' => $orderId,
            ];
        } elseif (str_contains($code, 'PERMATA')) {
            $payload['payment_type'] = 'permata';
        } else {
            // BNI, BCA, BRI, CIMB (default ke bni_va jika kode lain)
            $bank = 'bni';
            if (str_contains($code, 'BCA')) {
                $bank = 'bca';
            } elseif (str_contains($code, 'BRI')) {
                $bank = 'bri';
            } elseif (str_contains($code, 'CIMB')) {
                $bank = 'cimb';
            }

            $payload['payment_type'] = 'bank_transfer';
            $payload['bank_transfer'] = ['bank' => $bank];
        }

        $response = Http::withBasicAuth($this->serverKey, '')
            ->acceptJson()
            ->post($this->baseUrl . '/charge', $payload);

        $body = $response->json();

        if (!$response->successful() || !in_array((string) ($body['status_code'] ?? ''), ['200', '201'], true)) {
            $msg = $body['status_message'] ?? 'Gagal terhubung ke Midtrans Core API.';
            throw new RuntimeException('Midtrans Error: ' . $msg);
        }

        return $this->extractPaymentCode($body);
    }

    /**
     * Mengecek status transaksi langsung ke Midtrans (/v2/{order_id}/status)
     */
    public function getStatus(string $orderId): ?array
    {
        if (empty($this->serverKey)) {
            return null;
        }

        $response = Http::withBasicAuth($this->serverKey, '')
            ->acceptJson()
            ->get($this->baseUrl . '/' . urlencode($orderId) . '/status');

        if (!$response->successful()) {
            return null;
        }

        return $response->json();
    }

    /**
     * Ekstrak nomor VA / Bill Key / String QRIS dari respons Midtrans
     */
    private function extractPaymentCode(array $body): array
    {
        $paymentType = $body['payment_type'] ?? '';

        if ($paymentType === 'qris') {
            $qrString = $body['qr_string'] ?? ($body['actions'][0]['url'] ?? '');
            return [
                'kind'  => 'qris',
                'label' => 'Kode Pembayaran QRIS',
                'code'  => $qrString,
            ];
        }

        if ($paymentType === 'echannel') {
            $billerCode = $body['biller_code'] ?? '70012';
            $billKey    = $body['bill_key'] ?? '';
            return [
                'kind'  => 'va',
                'label' => 'Kode Bayar Mandiri (Biller ' . $billerCode . ')',
                'code'  => $billKey,
            ];
        }

        if (!empty($body['permata_va_number'])) {
            return [
                'kind'  => 'va',
                'label' => 'Nomor Virtual Account Permata',
                'code'  => $body['permata_va_number'],
            ];
        }

        $vaNumber = $body['va_numbers'][0]['va_number'] ?? '';
        return [
            'kind'  => 'va',
            'label' => 'Nomor Virtual Account',
            'code'  => $vaNumber,
        ];
    }
}

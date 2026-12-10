<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LaboratoryController as ApiLaboratoryController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\StaffBookingController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\EntryPassController;
use App\Http\Controllers\Api\IncidentRefundController;

/*
|--------------------------------------------------------------------------
| API Routes - Palapa Lab Reservation Backend
|--------------------------------------------------------------------------
*/

// --- PUBLIC ROUTES (Tanpa Autentikasi Token) ---
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Webhook Notifikasi Pembayaran Midtrans
Route::post('/midtrans/callback', function (\Illuminate\Http\Request $request) {
    $serverKey    = (string) config('services.midtrans.server_key');
    $orderId      = (string) $request->input('order_id');
    $statusCode   = (string) $request->input('status_code');
    $grossAmount  = (string) $request->input('gross_amount');
    $signatureKey = (string) $request->input('signature_key');

    // Validasi signature SHA-512 resmi Midtrans
    $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    if (!hash_equals($expectedSignature, $signatureKey)) {
        return response()->json(['message' => 'Invalid signature'], 403);
    }

    $booking = \App\Models\Booking::with('invoice')->where('booking_code', $orderId)->first();
    if (!$booking || !$booking->invoice) {
        return response()->json(['message' => 'Order not found'], 404);
    }

    $trxStatus   = (string) $request->input('transaction_status');
    $fraudStatus = (string) $request->input('fraud_status', 'accept');

    if (in_array($trxStatus, ['settlement', 'capture'], true) && $fraudStatus === 'accept') {
        \Illuminate\Support\Facades\DB::transaction(function () use ($booking) {
            \App\Models\Payment::where('invoice_id', $booking->invoice->invoice_id)
                ->whereNull('paid_at')
                ->update(['paid_at' => now()]);
            $booking->invoice->update(['payment_status' => 'paid_successful']);
            $booking->update(['status' => 'paid_confirmed']);
        });
    } elseif (in_array($trxStatus, ['expire', 'cancel', 'deny'], true)) {
        \Illuminate\Support\Facades\DB::transaction(function () use ($booking) {
            $booking->invoice->update(['payment_status' => 'expired']);
            $booking->update(['status' => 'cancelled']);
        });
    }

    return response()->json(['status' => 'ok']);
});

// Endpoint API Laboratorium (Menggunakan alias ApiLaboratoryController)
Route::get('/labs', [ApiLaboratoryController::class, 'index']);
Route::get('/labs/{id}', [ApiLaboratoryController::class, 'show']);


// --- PROTECTED ROUTES (Wajib Kirim Header: Authorization: Bearer <token>) ---
Route::middleware('auth:sanctum')->group(function () {

    // Auth & User Profile
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Client Booking Module
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/my-bookings', [BookingController::class, 'myBookings']);

    // Staff & Admin Verification Module
    Route::get('/staff/bookings', [StaffBookingController::class, 'index']);
    Route::patch('/staff/bookings/{id}/approve', [StaffBookingController::class, 'approve']);
    Route::patch('/staff/bookings/{id}/reject', [StaffBookingController::class, 'reject']);

    // Payment Module
    Route::get('/payments/vendors', [PaymentController::class, 'getVendors']);
    Route::post('/payments/pay', [PaymentController::class, 'payInvoice']);

    // Entry Pass Module
    Route::get('/entry-pass/{booking_id}', [EntryPassController::class, 'show']);
    Route::post('/staff/checkin', [EntryPassController::class, 'checkIn']);

    // Incident & Refund Module
    Route::post('/staff/incidents', [IncidentRefundController::class, 'reportIncident']);
    Route::post('/staff/process-refund', [IncidentRefundController::class, 'processRefund']);
});

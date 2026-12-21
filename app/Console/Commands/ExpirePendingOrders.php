<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending';

    protected $description = 'Periksa dan kedaluwarsakan pesanan pending yang telah melewati batas waktu pembayaran';

    public function handle(MidtransService $midtrans): int
    {
        Order::where('payment_status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->orderBy('id')
            ->chunkById(100, function ($orders) use ($midtrans) {
                foreach ($orders as $order) {
                    if (! $order->payment_reference) {
                        continue;
                    }

                    try {
                        $statusPayload = $midtrans->checkTransactionStatus($order->payment_reference);
                    } catch (Throwable $e) {
                        if ($this->isNotFoundException($e)) {
                            $statusPayload = [
                                'order_id' => $order->payment_reference,
                                'transaction_status' => 'expire',
                                'status_code' => '404',
                            ];
                        } else {
                            Log::warning('Gagal memeriksa status transaksi Midtrans untuk order kedaluwarsa.', [
                                'order_id' => $order->id,
                                'payment_reference' => $order->payment_reference,
                                'error' => $e->getMessage(),
                            ]);
                            continue;
                        }
                    }

                    if ((string) ($statusPayload['status_code'] ?? '') === '404' && empty($statusPayload['transaction_status'])) {
                        $statusPayload['transaction_status'] = 'expire';
                    }

                    $midtrans->syncOrderPaymentStatus($order, $statusPayload);
                }
            });

        return self::SUCCESS;
    }

    private function isNotFoundException(Throwable $e): bool
    {
        if ((int) $e->getCode() === 404) {
            return true;
        }

        $message = strtolower($e->getMessage());

        return str_contains($message, '404') || str_contains($message, "doesn't exist");
    }
}

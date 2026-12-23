<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BkashException;
use App\Services\BkashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * bKash Tokenized Checkout: start/retry a payment and handle the
 * browser callback bKash redirects to after checkout.
 *
 * An order is only marked paid after execute/query verification of
 * transactionStatus, amount, invoice number and currency - never from
 * the callback "status" parameter alone.
 */
class BkashController extends Controller
{
    public function __construct(private BkashService $bkash)
    {
    }

    /** Start (or retry) online bKash payment for the customer's own order. */
    public function pay(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if (! $order->canPayWithBkash()) {
            return back()->with('error', 'This order cannot be paid online anymore.');
        }
        if (! $this->bkash->isAvailable()) {
            return back()->with('error', 'bKash online payment is not available right now.');
        }

        try {
            $payment = $this->bkash->createPayment($order);
        } catch (BkashException $e) {
            $order->update(['gateway_status' => 'create_failed']);

            return back()->with('error', 'Could not start bKash payment: '.$e->getMessage());
        }

        $order->update([
            'payment_method' => 'bkash_gateway',
            'gateway_payment_id' => $payment['paymentID'],
            'gateway_status' => 'created',
        ]);

        return redirect()->away($payment['bkashURL']);
    }

    /** bKash redirects the customer's browser here after checkout. */
    public function callback(Request $request)
    {
        $paymentId = (string) $request->query('paymentID', '');
        $status = strtolower((string) $request->query('status', ''));

        $order = $paymentId !== ''
            ? Order::where('gateway_payment_id', $paymentId)->first()
            : null;

        if (! $order) {
            return redirect()->route('home')
                ->with('error', 'bKash payment could not be matched to an order.');
        }

        if ($order->payment_status === 'paid') {
            return $this->redirectToOrder($request, $order, 'success', 'Payment already confirmed for order '.$order->order_number.'.');
        }

        if (in_array($status, ['cancel', 'cancelled', 'failure', 'failed'], true)) {
            $order->update(['gateway_status' => $status === 'cancel' || $status === 'cancelled' ? 'cancelled' : 'failed']);

            return $this->redirectToOrder($request, $order, 'error',
                $status === 'cancel' || $status === 'cancelled'
                    ? 'bKash payment was cancelled. You can pay again from your order page.'
                    : 'bKash payment failed. You can try again from your order page.');
        }

        // status=success (or unknown): verify server-side before trusting it.
        $response = null;
        try {
            $response = $this->bkash->executePayment($paymentId, $order);
        } catch (BkashException) {
            // Execute may fail if already executed or on timeout - query instead.
            try {
                $response = $this->bkash->queryPayment($paymentId, $order);
            } catch (BkashException $e) {
                return $this->redirectToOrder($request, $order, 'error',
                    'We could not verify your bKash payment yet ('.$e->getMessage().'). If money was deducted, please contact us with order '.$order->order_number.'.');
            }
        }

        if (($response['transactionStatus'] ?? null) !== 'Completed') {
            try {
                $queried = $this->bkash->queryPayment($paymentId, $order);
                if (($queried['transactionStatus'] ?? null) === 'Completed') {
                    $response = $queried;
                }
            } catch (BkashException) {
                // Keep the execute response; verification below reports it.
            }
        }

        $mismatch = $this->bkash->verifyCompleted($response, $order);
        if ($mismatch !== null) {
            Log::warning('bKash callback verification failed', [
                'order' => $order->order_number,
                'reason' => $mismatch,
                'transaction_status' => $response['transactionStatus'] ?? null,
            ]);
            $order->update(['gateway_status' => 'verification_failed']);

            return $this->redirectToOrder($request, $order, 'error',
                'bKash payment could not be verified: '.$mismatch.' Please contact us with order '.$order->order_number.'.');
        }

        DB::transaction(function () use ($order, $response) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($locked->payment_status === 'paid') {
                return; // Idempotent: duplicate callback.
            }
            $locked->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
                'gateway_trx_id' => $response['trxID'] ?? null,
                'transaction_id' => $response['trxID'] ?? $locked->transaction_id,
                'gateway_status' => 'completed',
                'status' => $locked->status === 'pending' ? 'confirmed' : $locked->status,
            ]);
        });

        return $this->redirectToOrder($request, $order->fresh(), 'success',
            'bKash payment successful for order '.$order->order_number.'. Thank you!');
    }

    private function redirectToOrder(Request $request, Order $order, string $type, string $message)
    {
        if ($request->user() && $request->user()->id === $order->user_id) {
            return redirect()->route('account.orders.show', $order)->with($type, $message);
        }

        if ($request->user()) {
            return redirect()->route('home')->with($type, $message);
        }

        return redirect()->route('login')->with($type, $message.' Please log in to view your order.');
    }
}

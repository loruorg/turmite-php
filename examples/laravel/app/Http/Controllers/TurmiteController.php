<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Turmite\TurmiteClient;
use Turmite\TurmiteException;
use Turmite\Webhook;
use Turmite\WebhookException;

class TurmiteController
{
    public function pay(Order $order, TurmiteClient $turmite): RedirectResponse
    {
        try {
            $invoice = $turmite->createInvoice(
                priceAmount: $order->total,
                priceCurrency: $order->currency,
                orderId: (string) $order->id,
                orderDescription: "Order #{$order->id}",
                ipnCallbackUrl: route('turmite.ipn'),
                successUrl: url("/orders/{$order->id}"),
                cancelUrl: url('/cart'),
            );
        } catch (TurmiteException $e) {
            Log::error('Turmite invoice failed', ['order' => $order->id, 'status' => $e->status, 'code' => $e->errorCode, 'message' => $e->getMessage()]);

            return back()->withErrors('The crypto payment could not start. Try again.');
        }
        $order->update(['turmite_invoice_id' => $invoice->id]);

        return redirect()->away($invoice->invoiceUrl);
    }

    public function ipn(Request $request): Response
    {
        try {
            $event = Webhook::verify($request->getContent(), $request->headers->all(), config('services.turmite.ipn_secret'));
        } catch (WebhookException $e) {
            return response($e->getMessage(), $e->httpStatus());
        }

        if ($event->payment?->isPaid()) {
            // The invoice has the price of the order. `paid_at` makes a repeated IPN harmless.
            $changed = Order::where('id', $event->payment->orderId)
                ->where('turmite_invoice_id', $event->payment->invoiceId)
                ->whereNull('paid_at')
                ->update(['paid_at' => now(), 'turmite_payment_id' => $event->payment->paymentId]);
            Log::info('Turmite payment finished', ['payment' => $event->payment->paymentId, 'orders_changed' => $changed]);
        }

        return response('');
    }
}

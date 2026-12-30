<?php

declare(strict_types=1);

namespace Turmite\Tests;

/**
 * API answers for the unit tests.
 */
final class Examples
{
    public const PAYMENT = '{"payment_id":5524759814,"purchase_id":4709931082,"invoice_id":4522625843,"payment_status":"confirming",'
        . '"pay_address":"bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh","payin_extra_id":null,"price_amount":25,"price_currency":"usd",'
        . '"pay_amount":0.012345678901234567,"actually_paid":1.5e-7,"pay_currency":"eth","order_id":"ORDER-1001","order_description":"Order 1001",'
        . '"outcome_amount":null,"outcome_currency":"eth","network":"eth","network_precision":18,"smart_contract":null,"payin_hash":null,"payout_hash":null,'
        . '"payment_url":"https://pay.example.com/pay/Q7mX2pK9vT4nB8cR1sW6yZ3h","created_at":"2026-10-23T12:00:00.000Z","updated_at":"2026-10-23T12:14:03.512Z",'
        . '"expiration_estimate_date":"2026-10-23T13:00:00.000Z","parent_payment_id":null,"type":"crypto2crypto","time_limit":null,"burning_percent":null,'
        . '"payment_extra_ids":null,"amount_received":0.012345678901234567,"actually_paid_at_fiat":0,'
        . '"fee":{"currency":"eth","depositFee":0,"withdrawalFee":0.00002,"serviceFee":0}}';

    public const INVOICE = '{"id":"4522625843","token_id":"k3J9xQ2vT8mZ5wR1nB7cY4pL","order_id":"ORDER-1001","order_description":"Order 1001",'
        . '"price_amount":"25","price_currency":"usd","pay_currency":null,"ipn_callback_url":"https://shop.example.com/turmite/ipn",'
        . '"invoice_url":"https://pay.example.com/i/k3J9xQ2vT8mZ5wR1nB7cY4pL","success_url":"https://shop.example.com/orders/1001",'
        . '"cancel_url":"https://shop.example.com/cart","created_at":"2026-10-23T12:00:00.000Z","updated_at":"2026-10-23T12:00:00.000Z",'
        . '"expiration_estimate_date":"2026-10-24T12:00:00.000Z"}';

    public const PAYOUT = '{"id":"5000248325","batch_withdrawal_id":"5000000713","address":"TBMspfKq6FS8hXjXbxmFrpiN8xXmreBSmP","extra_id":null,'
        . '"currency":"usdttrc20","network":"tron","amount":"250","fee":"13.5","fee_currency":"trx","status":"sent","hash":"ab12","error":null,'
        . '"ipn_callback_url":null,"payout_description":null,"unique_external_id":"refund-1042","created_at":"2026-10-23T12:00:00.000Z",'
        . '"requested_at":null,"updated_at":"2026-10-23T12:05:00.000Z"}';

    public const BATCH = '{"id":"5000000713","withdrawals":[' . self::PAYOUT . ']}';
}

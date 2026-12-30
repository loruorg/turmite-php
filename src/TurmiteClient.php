<?php

declare(strict_types=1);

namespace Turmite;

use Turmite\Http\CurlTransport;
use Turmite\Http\Response;
use Turmite\Http\Transport;
use Turmite\Http\TransportException;
use Turmite\Internal\Decimal;
use Turmite\Internal\Fields;
use Turmite\Internal\Json;
use Turmite\Internal\MalformedData;

/**
 * Client for the merchant API. Each method throws TurmiteException when the request fails.
 *
 * Use an argument name in camel case for each API field: `price_amount` is `priceAmount`.
 */
final class TurmiteClient
{
    public const VERSION = '1.0.0';

    private readonly string $baseUrl;
    private readonly string $apiKey;
    private readonly Transport $transport;
    private ?string $token = null;

    /**
     * @param string $baseUrl The site URL of your Turmite server. It can have a path: `https://example.com/pay`.
     * @param string $apiKey  A project API key (`tm_...`).
     */
    public function __construct(string $baseUrl, #[\SensitiveParameter] string $apiKey, ?Transport $transport = null)
    {
        if (preg_match('~^https?://[^/\s?#]+[^\s?#]*$~Di', $baseUrl) !== 1) {
            throw new \InvalidArgumentException('The base URL must be a full URL such as https://pay.example.com.');
        }
        if (preg_match('/^[\x21-\x7e]+$/D', $apiKey) !== 1) {
            throw new \InvalidArgumentException('The API key is empty or contains a space or a line break.');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->transport = $transport ?? new CurlTransport();
    }

    /**
     * `GET /v1/status`: returns `OK` when the API is up.
     */
    public function status(): string
    {
        return $this->get('/v1/status', static fn(Fields $f): string => $f->string('message'));
    }

    /**
     * `GET /v1/currencies`: the tickers that the project takes now.
     *
     * @return list<string>
     */
    public function currencies(): array
    {
        return $this->get('/v1/currencies', static fn(Fields $f): array => $f->strings('currencies'));
    }

    /**
     * `GET /v1/full-currencies`: each ticker of the server with its details.
     *
     * @return list<Currency>
     */
    public function fullCurrencies(): array
    {
        return $this->get('/v1/full-currencies', static fn(Fields $f): array => $f->list('currencies', Currency::read(...)));
    }

    /**
     * `GET /v1/merchant/coins`: the tickers selected for the project.
     *
     * @return list<string>
     */
    public function merchantCoins(): array
    {
        return $this->get('/v1/merchant/coins', static fn(Fields $f): array => $f->strings('selectedCurrencies'));
    }

    /**
     * `GET /v1/min-amount`: the smallest payment in a ticker.
     */
    public function minAmount(string $currencyFrom, ?string $currencyTo = null, ?string $fiatEquivalent = null): MinAmount
    {
        return $this->get('/v1/min-amount', MinAmount::read(...), [
            'currency_from' => $currencyFrom,
            'currency_to' => $currencyTo,
            'fiat_equivalent' => $fiatEquivalent,
        ]);
    }

    /**
     * `GET /v1/estimate`: a price in the coin of the customer.
     */
    public function estimate(string|int|float $amount, string $currencyFrom, string $currencyTo): Estimate
    {
        return $this->get('/v1/estimate', Estimate::read(...), [
            'amount' => Decimal::text($amount),
            'currency_from' => $currencyFrom,
            'currency_to' => $currencyTo,
        ]);
    }

    /**
     * `POST /v1/invoice`: send the customer to `invoiceUrl`.
     */
    public function createInvoice(
        string|int|float $priceAmount,
        string $priceCurrency,
        ?string $orderId = null,
        ?string $orderDescription = null,
        ?string $ipnCallbackUrl = null,
        ?string $successUrl = null,
        ?string $cancelUrl = null,
        ?string $payCurrency = null,
    ): Invoice {
        return $this->post('/v1/invoice', Invoice::read(...), [
            'price_amount' => Decimal::text($priceAmount),
            'price_currency' => $priceCurrency,
            'order_id' => $orderId,
            'order_description' => $orderDescription,
            'ipn_callback_url' => $ipnCallbackUrl,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'pay_currency' => $payCurrency,
        ]);
    }

    /**
     * `POST /v1/invoice-payment`: creates the payment of an invoice, or returns the open payment in that coin.
     */
    public function createInvoicePayment(string $invoiceId, string $payCurrency, ?string $purchaseId = null): Payment
    {
        return $this->post('/v1/invoice-payment', Payment::read(...), [
            'iid' => $invoiceId,
            'pay_currency' => $payCurrency,
            'purchase_id' => $purchaseId,
        ]);
    }

    /**
     * `POST /v1/payment`: a payment for your own checkout page.
     *
     * @param string|int|float|null $payAmount      A fixed amount in `payCurrency`. Without it, the server converts the price.
     * @param string|null           $idempotencyKey A second request with the same key returns the first payment.
     */
    public function createPayment(
        string|int|float $priceAmount,
        string $priceCurrency,
        string $payCurrency,
        ?string $orderId = null,
        ?string $orderDescription = null,
        ?string $ipnCallbackUrl = null,
        ?string $successUrl = null,
        ?string $cancelUrl = null,
        string|int|float|null $payAmount = null,
        ?string $purchaseId = null,
        ?string $idempotencyKey = null,
    ): Payment {
        return $this->post('/v1/payment', Payment::read(...), [
            'price_amount' => Decimal::text($priceAmount),
            'price_currency' => $priceCurrency,
            'pay_currency' => $payCurrency,
            'order_id' => $orderId,
            'order_description' => $orderDescription,
            'ipn_callback_url' => $ipnCallbackUrl,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'pay_amount' => $payAmount === null ? null : Decimal::text($payAmount),
            'purchase_id' => $purchaseId,
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    /**
     * `GET /v1/payment/{payment_id}`
     */
    public function getPayment(string $paymentId): Payment
    {
        return $this->get('/v1/payment/' . rawurlencode($paymentId), Payment::read(...));
    }

    /**
     * `GET /v1/payment`: one page of payments.
     *
     * @param int|null    $limit    1 to 500. The default is 10.
     * @param int|null    $page     The first page is 0.
     * @param string|null $sortBy   A payment field, such as `created_at`.
     * @param string|null $orderBy  `asc` or `desc`.
     * @param string|null $dateFrom A date or a date and time.
     */
    public function listPayments(
        ?int $limit = null,
        ?int $page = null,
        ?string $sortBy = null,
        ?string $orderBy = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $invoiceId = null,
        ?string $paymentStatus = null,
        ?string $orderId = null,
    ): PaymentPage {
        return $this->get('/v1/payment', PaymentPage::read(...), [
            'limit' => $limit,
            'page' => $page,
            'sortBy' => $sortBy,
            'orderBy' => $orderBy,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'invoiceId' => $invoiceId,
            'payment_status' => $paymentStatus,
            'order_id' => $orderId,
        ]);
    }

    /**
     * `GET /v1/balance`: the payment totals for each ticker.
     *
     * @return array<string, Balance>
     */
    public function balance(): array
    {
        return $this->get('/v1/balance', static fn(Fields $f): array => $f->map(Balance::read(...)));
    }

    /**
     * `POST /v1/auth` with the email and password of a dashboard user.
     * The client keeps the token (valid for 5 minutes) for the payout methods, and returns it.
     */
    public function auth(string $email, #[\SensitiveParameter] string $password): string
    {
        return $this->token = $this->post('/v1/auth', static fn(Fields $f): string => $f->string('token'), [
            'email' => $email,
            'password' => $password,
        ]);
    }

    /**
     * `POST /v1/payout`. Call auth() first.
     *
     * @param non-empty-list<Withdrawal> $withdrawals    1 to 100.
     * @param string|null                $ipnCallbackUrl For each withdrawal without its own URL.
     * @param string|null                $token          Replaces the token of auth().
     */
    public function createPayout(array $withdrawals, ?string $ipnCallbackUrl = null, #[\SensitiveParameter] ?string $token = null): PayoutBatch
    {
        return $this->post('/v1/payout', PayoutBatch::read(...), [
            'withdrawals' => $withdrawals,
            'ipn_callback_url' => $ipnCallbackUrl,
        ], $this->bearer($token));
    }

    /**
     * `POST /v1/payout/{batch_id}/verify` with the current two-factor code of the user.
     */
    public function verifyPayout(string $batchId, #[\SensitiveParameter] string $verificationCode, #[\SensitiveParameter] ?string $token = null): PayoutBatch
    {
        return $this->post('/v1/payout/' . rawurlencode($batchId) . '/verify', PayoutBatch::read(...), [
            'verification_code' => $verificationCode,
        ], $this->bearer($token));
    }

    /**
     * `GET /v1/payout/{batch_id}`
     */
    public function getPayout(string $batchId): PayoutBatch
    {
        return $this->get('/v1/payout/' . rawurlencode($batchId), PayoutBatch::read(...));
    }

    /**
     * `GET /v1/payout`: one page of payouts. Call auth() first.
     *
     * @param int|null $limit 1 to 500. The default is 10.
     * @param int|null $page  The first page is 0.
     */
    public function listPayouts(
        ?string $batchId = null,
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $order = null,
        ?int $limit = null,
        ?int $page = null,
        #[\SensitiveParameter]
        ?string $token = null,
    ): PayoutPage {
        return $this->get('/v1/payout', PayoutPage::read(...), [
            'batch_id' => $batchId,
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'order' => $order,
            'limit' => $limit,
            'page' => $page,
        ], $this->bearer($token));
    }

    /**
     * `POST /v1/payout/validate-address`: throws when the address is not valid for the ticker.
     */
    public function validateAddress(string $address, string $currency): void
    {
        $this->request('POST', '/v1/payout/validate-address', ['address' => $address, 'currency' => $currency]);
    }

    /**
     * `GET /v1/payout/fee`: the network fee of a payout.
     */
    public function payoutFee(string $currency, string|int|float|null $amount = null): PayoutFee
    {
        return $this->get('/v1/payout/fee', PayoutFee::read(...), [
            'currency' => $currency,
            'amount' => $amount === null ? null : Decimal::text($amount),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function bearer(#[\SensitiveParameter] ?string $token): array
    {
        $token ??= $this->token;
        if ($token === null) {
            throw new TurmiteException(0, TurmiteException::TOKEN_REQUIRED, 'Call auth() first, or pass a token');
        }

        return ['authorization' => 'Bearer ' . $token];
    }

    /**
     * @template T
     *
     * @param callable(Fields): T            $read
     * @param array<string, string|int|null> $query
     * @param array<string, string>          $headers
     *
     * @return T
     */
    private function get(string $path, callable $read, array $query = [], array $headers = []): mixed
    {
        $query = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $this->read($this->request('GET', $path . ($query === '' ? '' : '?' . $query), null, $headers), $read);
    }

    /**
     * @template T
     *
     * @param callable(Fields): T   $read
     * @param array<string, mixed>  $body
     * @param array<string, string> $headers
     *
     * @return T
     */
    private function post(string $path, callable $read, #[\SensitiveParameter] array $body, array $headers = []): mixed
    {
        return $this->read($this->request('POST', $path, $body, $headers), $read);
    }

    /**
     * @template T
     *
     * @param callable(Fields): T $read
     *
     * @return T
     */
    private function read(Response $response, callable $read): mixed
    {
        try {
            return $read(Fields::of(Json::decode($response->body)));
        } catch (MalformedData $e) {
            throw new TurmiteException($response->status, TurmiteException::INVALID_RESPONSE, $e->getMessage(), $e);
        }
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string>     $headers
     */
    private function request(string $method, string $path, #[\SensitiveParameter] ?array $body = null, #[\SensitiveParameter] array $headers = []): Response
    {
        $headers += [
            'accept' => 'application/json',
            'user-agent' => 'turmite-php/' . self::VERSION,
            'x-api-key' => $this->apiKey,
        ];
        if ($body !== null) {
            $headers['content-type'] = 'application/json';
            $body = Json::encode(array_filter($body, static fn(mixed $value): bool => $value !== null));
        }

        try {
            $response = $this->transport->send($method, $this->baseUrl . $path, $headers, $body);
        } catch (TransportException $e) {
            throw new TurmiteException(0, $e->timedOut ? TurmiteException::TIMEOUT : TurmiteException::NETWORK_ERROR, 'The request failed: ' . $e->getMessage(), $e);
        }
        if ($response->status < 200 || $response->status > 299) {
            throw $this->error($response);
        }

        return $response;
    }

    private function error(Response $response): TurmiteException
    {
        $code = null;
        $message = null;
        try {
            $fields = Fields::of(Json::decode($response->body));
            $code = $fields->optionalString('code');
            $message = $fields->optionalString('message');
        } catch (MalformedData) {
            // A proxy or another server can answer with HTML.
        }

        return new TurmiteException($response->status, $code ?? 'HTTP_' . $response->status, $message ?? match (true) {
            $response->status >= 300 && $response->status < 400 => "The server answered {$response->status} with a redirect. Use the final URL as the base URL.",
            default => "The server answered {$response->status} without an error message.",
        });
    }
}

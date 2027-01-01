# turmite/sdk

PHP client for [Turmite](https://turmite.com), a free crypto payment gateway that you run on your own server. It creates
invoices, payments and payouts through the merchant API, and it verifies webhooks.

Docs: [PHP SDK](https://turmite.com/docs/php/), [merchant API](https://turmite.com/docs/merchant-api/),
[webhooks](https://turmite.com/docs/webhooks/). The server: [turmitehq/turmite](https://github.com/turmitehq/turmite).

## Requirements

- PHP 8.1 or later with the `curl` and `json` extensions. The package needs no other package.
- A Turmite server, with an API key and the IPN secret of a project.

## Install

```sh
composer require turmite/sdk
```

## Take a payment

Create an invoice and send the customer to its page. The customer selects the coin there. This is `pay.php`:

```php
use Turmite\TurmiteClient;
use Turmite\TurmiteException;

require __DIR__ . '/vendor/autoload.php';

$turmite = new TurmiteClient((string) getenv('TURMITE_URL'), (string) getenv('TURMITE_API_KEY'));

try {
    $invoice = $turmite->createInvoice(
        priceAmount: '49.90',
        priceCurrency: 'usd',
        orderId: '1042',
        orderDescription: 'Order #1042',
        ipnCallbackUrl: 'https://shop.example.com/ipn.php',
        successUrl: 'https://shop.example.com/orders/1042',
        cancelUrl: 'https://shop.example.com/cart',
    );
} catch (TurmiteException $e) {
    error_log("Turmite: HTTP {$e->status} {$e->errorCode}: {$e->getMessage()}");
    http_response_code(502);
    exit('The crypto payment could not start. Try again.');
}

// Save $invoice->id with your order, then send the customer to the checkout.
header('Location: ' . $invoice->invoiceUrl, true, 303);
```

The names of the arguments and properties are those of the API in camel case: `price_amount` is `priceAmount`.
Amounts are decimal strings, and each ID is a string. An amount in a request can also be an int or a float.

## Mark the order paid

Turmite sends an IPN to `ipnCallbackUrl` when the status of the payment changes. This is `ipn.php`:

```php
use Turmite\Webhook;
use Turmite\WebhookException;

require __DIR__ . '/vendor/autoload.php';

try {
    $event = Webhook::verify((string) file_get_contents('php://input'), $_SERVER, (string) getenv('TURMITE_IPN_SECRET'));
} catch (WebhookException $e) {
    http_response_code($e->httpStatus());
    exit($e->getMessage());
}

$payment = $event->payment;
if ($payment !== null && $payment->isPaid()) {
    // Load the order, compare the invoice ID, the price and the currency, and mark it paid one time.
    error_log("Order {$payment->orderId}: {$payment->priceAmount} {$payment->priceCurrency} paid with payment {$payment->paymentId}");
}
```

- Give `Webhook::verify()` the raw body, before JSON parsing. The headers can be `$_SERVER`, `getallheaders()`, or an
  array with a string or a list for each name.
- Ship the order only when `isPaid()` is true, which is the status `finished`.
- The same IPN can come more than one time, so the update of the order must be safe to repeat.
- For an endpoint that you add in the dashboard, use the secret of that endpoint. `$event->name` has the event name,
  `$event->payment` or `$event->payout` has the object, and `$event->deliveryId` has the delivery ID.

`Webhook::verify()` checks `x-turmite-timestamp` and `x-turmite-signature`, and refuses a time more than 5 minutes from
your clock. For code that already uses the older header, `Webhook::verifyIpnSignature($rawBody, $header, $secret)`
checks `x-turmite-sig`.

## Laravel

Add the settings to `.env` (`TURMITE_URL`, `TURMITE_API_KEY`, `TURMITE_IPN_SECRET`) and to `config/services.php`:

```php
'turmite' => [
    'url' => env('TURMITE_URL'),
    'key' => env('TURMITE_API_KEY'),
    'ipn_secret' => env('TURMITE_IPN_SECRET'),
],
```

Bind the client in `app/Providers/AppServiceProvider.php`:

```php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Turmite\TurmiteClient;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TurmiteClient::class, fn () => new TurmiteClient(
            config('services.turmite.url'),
            config('services.turmite.key'),
        ));
    }
}
```

Add the routes to `routes/web.php`:

```php
use App\Http\Controllers\TurmiteController;
use Illuminate\Support\Facades\Route;

Route::post('/orders/{order}/pay', [TurmiteController::class, 'pay']);

// Turmite sends no session and no CSRF token, so this route is outside the web group.
Route::post('/turmite/ipn', [TurmiteController::class, 'ipn'])->withoutMiddleware('web')->name('turmite.ipn');
```

The controller, `app/Http/Controllers/TurmiteController.php`. The `orders` table has the columns `total`, `currency`,
`turmite_invoice_id`, `turmite_payment_id` and `paid_at`. The example keeps the last
invoice of an order. A customer who starts a payment two times can still pay the first invoice, so if your shop allows that,
save each invoice ID of the order.

```php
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
```

## Symfony

Set `TURMITE_URL`, `TURMITE_API_KEY` and `TURMITE_IPN_SECRET` in the environment, and add the client to
`config/services.yaml`:

```yaml
services:
  Turmite\TurmiteClient:
    arguments: ['%env(TURMITE_URL)%', '%env(TURMITE_API_KEY)%']
```

The controller, `src/Controller/TurmiteController.php`, with the same `orders` table and Doctrine DBAL:

```php
namespace App\Controller;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Turmite\TurmiteClient;
use Turmite\TurmiteException;
use Turmite\Webhook;
use Turmite\WebhookException;

final class TurmiteController
{
    public function __construct(
        private readonly Connection $db,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route('/orders/{id}/pay', methods: ['POST'])]
    public function pay(int $id, Request $request, TurmiteClient $turmite, UrlGeneratorInterface $urls): Response
    {
        $order = $this->db->fetchAssociative('SELECT total, currency FROM orders WHERE id = ?', [$id]);
        if ($order === false) {
            return new Response('Order not found', 404);
        }

        try {
            $invoice = $turmite->createInvoice(
                priceAmount: $order['total'],
                priceCurrency: $order['currency'],
                orderId: (string) $id,
                orderDescription: "Order #{$id}",
                ipnCallbackUrl: $urls->generate('turmite_ipn', [], UrlGeneratorInterface::ABSOLUTE_URL),
                successUrl: $request->getUriForPath("/orders/{$id}"),
                cancelUrl: $request->getUriForPath('/cart'),
            );
        } catch (TurmiteException $e) {
            $this->logger->error('Turmite invoice failed', ['order' => $id, 'status' => $e->status, 'code' => $e->errorCode, 'message' => $e->getMessage()]);

            return new Response('The crypto payment could not start. Try again.', 502);
        }
        $this->db->update('orders', ['turmite_invoice_id' => $invoice->id], ['id' => $id]);

        return new RedirectResponse($invoice->invoiceUrl, 303);
    }

    #[Route('/turmite/ipn', name: 'turmite_ipn', methods: ['POST'])]
    public function ipn(Request $request, #[Autowire('%env(TURMITE_IPN_SECRET)%')] string $secret): Response
    {
        try {
            $event = Webhook::verify($request->getContent(), $request->headers->all(), $secret);
        } catch (WebhookException $e) {
            return new Response($e->getMessage(), $e->httpStatus());
        }

        if ($event->payment?->isPaid()) {
            // The invoice has the price of the order. `paid_at` makes a repeated IPN harmless.
            $changed = $this->db->executeStatement(
                'UPDATE orders SET paid_at = CURRENT_TIMESTAMP, turmite_payment_id = ? WHERE id = ? AND turmite_invoice_id = ? AND paid_at IS NULL',
                [$event->payment->paymentId, $event->payment->orderId, $event->payment->invoiceId],
            );
            $this->logger->info('Turmite payment finished', ['payment' => $event->payment->paymentId, 'orders_changed' => $changed]);
        }

        return new Response();
    }
}
```

## Your own HTTP client

The client uses cURL with a timeout of 30 seconds. For another timeout, pass `new CurlTransport(timeout: 10)` as the third
argument. For a PSR-18 client, pass `Psr18Transport`, for example with Guzzle:

```php
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Turmite\Http\Psr18Transport;
use Turmite\TurmiteClient;

$factory = new HttpFactory();
$turmite = new TurmiteClient($url, $apiKey, new Psr18Transport(new Client(['timeout' => 20]), $factory, $factory));
```

## Payouts

A dashboard user signs in, and the two-factor code of that user approves the batch. The client keeps the token, which is
valid for 5 minutes.

```php
use Turmite\Withdrawal;

$turmite->auth('ops@example.com', $password);
$batch = $turmite->createPayout([
    new Withdrawal('TBMspfKq6FS8hXjXbxmFrpiN8xXmreBSmP', 'usdttrc20', '120.00', uniqueExternalId: 'refund-1042'),
]);
$turmite->verifyPayout($batch->id, $totpCode);
```

## Errors

A failed request throws `TurmiteException` with `status` (the HTTP status, or 0 when no response came), `errorCode` and
the message. `errorCode` is a [code of the API](https://turmite.com/docs/errors/), or one of these:

| Code | Cause |
|---|---|
| `NETWORK_ERROR` | The request failed before a response came |
| `TIMEOUT` | No response in time |
| `TOKEN_REQUIRED` | A payout method was called before `auth()` and without a token |
| `INVALID_RESPONSE` | The answer is not the documented JSON |
| `HTTP_<status>` | An error response without a `code` |

`Webhook::verify()` throws `WebhookException`. Answer with its `httpStatus()`: 401 for the signature, 400 for the body.

## Tests

```sh
composer install
composer lint && composer analyse && composer test
examples/test.sh laravel   # or plain, symfony: runs the example of this page in a new app
```

## License

MIT

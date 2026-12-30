<?php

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

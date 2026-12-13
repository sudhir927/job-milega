<?php

namespace App\Controllers\Api\V1;

use App\Libraries\ApiException;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Razorpay order creation, payment verification, webhook handling, and invoice PDF endpoints.
 */
class PaymentController extends ApiController
{
    private PaymentService $paymentService;

    public function __construct()
    {
        $this->paymentService = new PaymentService();
    }

    /**
     * POST /api/v1/payments/create-order
     */
    public function createOrder(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'plan_id' => 'required|is_natural_no_zero',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $order = $this->paymentService->createOrder((int) $this->authUser()->id, (int) $data['plan_id']);

            return $this->success($order, 'Razorpay order created.', 201);
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/payments/verify
     */
    public function verify(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'razorpay_order_id'   => 'required|string|max_length[100]',
            'razorpay_payment_id' => 'required|string|max_length[100]',
            'razorpay_signature'  => 'required|string|max_length[255]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $result = $this->paymentService->verifyPayment((int) $this->authUser()->id, $data);

            return $this->success($result, 'Payment verified and subscription activated.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/payments/webhook
     */
    public function webhook(): ResponseInterface
    {
        $rawBody   = (string) $this->request->getBody();
        $signature = $this->request->getHeaderLine('X-Razorpay-Signature');

        try {
            $result = $this->paymentService->handleWebhook($rawBody, $signature);

            return $this->success($result, 'Webhook processed.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * GET /api/v1/payments
     */
    public function history(): ResponseInterface
    {
        $items = $this->paymentService->listUserPayments((int) $this->authUser()->id);

        return $this->success(['items' => $items], 'Payment history fetched.');
    }

    /**
     * GET /api/v1/payments/{id}/invoice
     */
    public function invoice(int $paymentId): ResponseInterface
    {
        try {
            $pdfBytes = (new InvoiceService())->generatePaymentInvoicePdf($paymentId, (int) $this->authUser()->id);

            return $this->response
                ->setStatusCode(200)
                ->setContentType('application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="jobsathi-invoice-' . $paymentId . '.pdf"')
                ->setBody($pdfBytes);
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }
}

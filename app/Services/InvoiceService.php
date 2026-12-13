<?php

namespace App\Services;

use App\Libraries\ApiException;
use Config\Database;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Generates PDF invoices for paid subscriptions using Dompdf.
 */
class InvoiceService
{
    /**
     * Render and return raw PDF bytes for a paid payment belonging to $userId.
     */
    public function generatePaymentInvoicePdf(int $paymentId, int $userId): string
    {
        $db  = Database::connect();
        $row = $db->table('payments pay')
            ->select('pay.*, u.name AS user_name, u.email AS user_email, p.name AS plan_name, p.duration_days, p.job_posts_limit, p.contact_unlock_limit, p.featured_limit')
            ->join('users u', 'u.id = pay.user_id')
            ->join('plans p', 'p.id = pay.plan_id')
            ->where('pay.id', $paymentId)
            ->get()
            ->getRowArray();

        if (! is_array($row)) {
            throw new ApiException('Payment record not found.', 404);
        }

        if ((int) $row['user_id'] !== $userId) {
            throw new ApiException('Forbidden: you cannot access this invoice.', 403);
        }

        if ($row['status'] !== 'paid') {
            throw new ApiException('Invoice is available only for paid transactions.', 422);
        }

        $html = view('pdf/invoice', [
            'invoice_number'       => 'INV-' . str_pad((string) $row['id'], 6, '0', STR_PAD_LEFT),
            'paid_at'              => (string) ($row['updated_at'] ?? $row['created_at'] ?? date('Y-m-d H:i:s')),
            'customer_name'        => $row['user_name'] ?: 'JobSathi Employer',
            'customer_email'       => $row['user_email'] ?: '-',
            'plan_name'            => $row['plan_name'],
            'duration_days'        => (int) $row['duration_days'],
            'job_posts_limit'      => (int) $row['job_posts_limit'],
            'contact_unlock_limit' => (int) $row['contact_unlock_limit'],
            'featured_limit'       => (int) $row['featured_limit'],
            'amount'               => (float) $row['amount'],
            'razorpay_order_id'    => (string) $row['razorpay_order_id'],
            'razorpay_payment_id'  => (string) ($row['razorpay_payment_id'] ?? '-'),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}

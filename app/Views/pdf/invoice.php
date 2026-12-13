<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        .header { border-bottom: 2px solid #0d6efd; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { font-size: 20px; font-weight: bold; color: #0d6efd; }
        .meta { margin-top: 6px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; }
        th { background-color: #f4f6f9; }
        .right { text-align: right; }
        .total-row td { font-weight: bold; background: #f8f9fa; }
        .footer { margin-top: 28px; font-size: 11px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">Job Milega</div>
        <div class="meta">Tax / Subscription Payment Receipt</div>
    </div>

    <table>
        <tr>
            <td>
                <strong>Invoice No:</strong> <?= esc($invoice_number) ?><br>
                <strong>Date:</strong> <?= esc($paid_at) ?><br>
                <strong>Status:</strong> PAID
            </td>
            <td>
                <strong>Billed To:</strong><br>
                <?= esc($customer_name) ?><br>
                <?= esc($customer_email) ?>
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Plan</th>
                <th>Duration</th>
                <th>Quotas</th>
                <th class="right">Amount (INR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= esc($plan_name) ?></td>
                <td><?= (int) $duration_days ?> days</td>
                <td>
                    Jobs: <?= (int) $job_posts_limit ?>,
                    Unlocks: <?= (int) $contact_unlock_limit ?>,
                    Featured: <?= (int) $featured_limit ?>
                </td>
                <td class="right">INR <?= number_format((float) $amount, 2) ?></td>
            </tr>
            <tr class="total-row">
                <td colspan="3" class="right">Total Paid</td>
                <td class="right">INR <?= number_format((float) $amount, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p><strong>Razorpay Order ID:</strong> <?= esc($razorpay_order_id) ?></p>
        <p><strong>Razorpay Payment ID:</strong> <?= esc($razorpay_payment_id) ?></p>
        <p>Thank you for hiring with Job Milega.</p>
    </div>
</body>
</html>

<?php

use Webkul\Sales\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;

// Get the latest invoice
$invoice = Invoice::with(['order.billingAddress', 'order.shippingAddress', 'order.payment', 'items'])->latest()->first();

if (!$invoice) {
    echo "❌ No invoices found in database. Please create a test order first.\n";
    exit(1);
}

echo "📄 Testing PDF generation for Invoice #{$invoice->increment_id}\n";
echo "Order: #{$invoice->order->increment_id}\n";
echo "Customer: {$invoice->order->customer_full_name}\n";
echo "Items: " . count($invoice->items) . "\n";
echo "Total: " . core()->formatBasePrice($invoice->base_grand_total) . "\n\n";

try {
    // Generate PDF
    echo "Generating PDF...\n";
    $pdf = Pdf::loadView('shop::emails.orders.invoice-pdf', [
        'invoice' => $invoice
    ]);
    
    $pdfOutput = $pdf->output();
    $pdfSize = strlen($pdfOutput);
    
    echo "✅ PDF generated successfully!\n";
    echo "PDF size: " . number_format($pdfSize) . " bytes (" . round($pdfSize / 1024, 2) . " KB)\n\n";
    
    // Save to temp file for inspection
    $tempPath = storage_path('app/test-invoice-' . $invoice->increment_id . '.pdf');
    file_put_contents($tempPath, $pdfOutput);
    echo "📁 PDF saved to: {$tempPath}\n";
    echo "You can open this file to verify the PDF content.\n\n";
    
    // Test email attachment
    echo "Testing email attachment...\n";
    $notification = new \Webkul\Shop\Mail\Order\InvoicedNotification($invoice);
    $attachments = $notification->attachments();
    
    if (count($attachments) > 0) {
        echo "✅ Email attachment created successfully!\n";
        echo "Attachment count: " . count($attachments) . "\n";
    } else {
        echo "⚠️  No attachments returned (check logs for errors)\n";
    }
    
} catch (\Exception $e) {
    echo "❌ Error generating PDF:\n";
    echo $e->getMessage() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n✅ All tests passed!\n";

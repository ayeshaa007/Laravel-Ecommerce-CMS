<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Response;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderExportController extends Controller
{
    /**
     * Export orders as CSV.
     */
    public function exportOrdersCsv()
    {
        $filename = 'orders-' . now()->format('Y-m-d-His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Order ID',
                'Customer Name',
                'Email',
                'Total Amount',
                'Status',
                'Payment Method',
                'Created At',
                'Archived',
                'Archived At',
            ]);

            Order::with('user')->get()->each(function (Order $order) use ($file) {
                fputcsv($file, [
                    $order->id,
                    $order->contact_name,
                    $order->contact_email,
                    number_format($order->total_amount, 2),
                    ucfirst($order->status),
                    $order->payment_method_label,
                    $order->created_at->format('Y-m-d H:i:s'),
                    $order->archived_at !== null ? 'Yes' : 'No',
                    $order->archived_at?->format('Y-m-d H:i:s'),
                ]);
            });

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    /**
     * Export inventory as CSV.
     */
    public function exportInventoryCsv()
    {
        $filename = 'inventory-' . now()->format('Y-m-d-His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Product ID', 'Product Name', 'SKU', 'Quantity On Hand', 'Low Stock Threshold', 'Status']);

            Product::get()->each(function (Product $product) use ($file) {
                $status = $product->quantity <= $product->low_stock_threshold ? 'Low Stock' : 'OK';

                fputcsv($file, [
                    $product->id,
                    $product->name,
                    $product->sku ?? 'N/A',
                    $product->quantity,
                    $product->low_stock_threshold,
                    $status,
                ]);
            });

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    /**
     * Generate and download invoice PDF for an order.
     */
    public function invoicePdf(Order $order)
    {
        $this->ensurePdfAvailable();

        $order->load(['user', 'orderItems.product']);

        $pdf = Pdf::loadView('admin.pdf.invoice', compact('order'));

        return $pdf->download("invoice-{$order->id}.pdf");
    }

    /**
     * Generate and download packing slip PDF for an order.
     */
    public function packingSlipPdf(Order $order)
    {
        $this->ensurePdfAvailable();

        $order->load('orderItems.product');

        $pdf = Pdf::loadView('admin.pdf.packing-slip', compact('order'));

        return $pdf->download("packing-slip-{$order->id}.pdf");
    }

    /**
     * Defensive fallback: if the DomPDF package is ever removed from the
     * deployment, return a clear service error instead of a fatal.
     */
    private function ensurePdfAvailable(): void
    {
        abort_unless(class_exists(Pdf::class), 503, 'PDF export is not configured.');
    }
}

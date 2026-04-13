<?php

namespace Webkul\Shop\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Payment\Payment\Flutterwave as FlutterwavePayment;

use Webkul\Sales\Repositories\InvoiceRepository;

class FlutterwaveController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @param  \Webkul\Sales\Repositories\OrderRepository    $orderRepository
     * @param  \Webkul\Sales\Repositories\InvoiceRepository  $invoiceRepository
     * @return void
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository
    )
    {
    }

    /**
     * Process Flutterwave payment.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function process()
    {
        $cart = Cart::getCart();

        if (! $cart) {
            return redirect()->route('shop.checkout.cart.index');
        }
        
        $flutterwave = new FlutterwavePayment();
        $result = $flutterwave->initializePayment($cart);

        if ($result['success']) {
            // Store transaction reference in session
            session(['flutterwave_tx_ref' => $result['tx_ref']]);
            
            return redirect($result['payment_link']);
        }

        session()->flash('error', $result['message'] ?? 'Payment initialization failed');
        
        return redirect()->route('shop.checkout.onepage.index');
    }

    /**
     * Handle Flutterwave callback.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function callback(Request $request)
    {
        $status = $request->get('status');
        $transactionId = $request->get('transaction_id');

        if ($status !== 'successful' || ! $transactionId) {
            session()->flash('error', 'Payment was not successful');
            return redirect()->route('shop.checkout.onepage.index');
        }

        // Verify the payment
        $flutterwave = new FlutterwavePayment();
        $verification = $flutterwave->verifyPayment($transactionId);

        if (! $verification['success']) {
            session()->flash('error', 'Payment verification failed');
            return redirect()->route('shop.checkout.onepage.index');
        }

        $paymentData = $verification['data'];
        $cart = Cart::getCart();

        if (! $cart) {
            session()->flash('error', 'Cart not found');
            return redirect()->route('shop.checkout.cart.index');
        }

        if ((float) $paymentData['amount'] !== (float) $cart->grand_total) {
            Log::error('Flutterwave: Amount mismatch', [
                'paid' => $paymentData['amount'],
                'expected' => $cart->grand_total,
            ]);
            session()->flash('error', 'Payment amount mismatch');
            return redirect()->route('shop.checkout.onepage.index');
        }

        // Create Order
        try {
            $data = (new \Webkul\Sales\Transformers\OrderResource($cart))->jsonSerialize();
            
            $order = $this->orderRepository->create($data);

            // Update order status to processing
            $this->orderRepository->update(['status' => 'processing'], $order->id);

            // Create invoice if configured
            if (core()->getConfigData('sales.payment_methods.flutterwave.create_invoice')) {
                $this->invoiceRepository->create($this->prepareInvoiceData($order));
            }

            Cart::deActivateCart();
            session()->flash('order_id', $order->id);

            return redirect()->route('shop.checkout.onepage.success');

        } catch (\Exception $e) {
            Log::error('Order Creation Failed: ' . $e->getMessage());
            session()->flash('error', 'Order creation failed');
            return redirect()->route('shop.checkout.onepage.index');
        }
    }

    /**
     * Handle Flutterwave webhook.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function webhook(Request $request)
    {
        // Verify webhook signature
        $secretHash = core()->getConfigData('sales.payment_methods.flutterwave.webhook_secret');
        $signature = $request->header('verif-hash');

        if (! $signature || $signature !== $secretHash) {
            Log::warning('Flutterwave: Invalid webhook signature');
            
            return response()->json(['status' => 'error'], 401);
        }

        $payload = $request->all();

        if ($payload['event'] === 'charge.completed' && $payload['data']['status'] === 'successful') {
            $orderId = $payload['data']['meta']['order_id'] ?? null;
            $cartId = $payload['data']['meta']['cart_id'] ?? null;

            $order = null;

            if ($orderId) {
                $order = $this->orderRepository->find($orderId);
            } elseif ($cartId) {
                $order = $this->orderRepository->findOneByField('cart_id', $cartId);
            }

            if ($order && $order->status === 'pending') {
                $this->orderRepository->update([
                    'status' => 'processing',
                ], $order->id);

                Log::info('Flutterwave: Order updated via webhook', ['order_id' => $order->id]);
            }
        }

        return response()->json(['status' => 'success']);
    }
    /**
     * Prepares order's invoice data for creation.
     *
     * @param  \Webkul\Sales\Models\Order  $order
     * @return array
     */
    protected function prepareInvoiceData($order)
    {
        $invoiceData = [
            'order_id' => $order->id,
            'invoice'  => ['items' => []],
        ];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        return $invoiceData;
    }
}

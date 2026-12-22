<?php

namespace App\Http\Controllers\Web\Customer;

use App\Models\Alert;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\BkashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The CUSTOMER starts a payment on the bKash page (requirement 6.4).
 * Only routes with auth + role:customer reach this controller.
 *
 *   advance()       POST /customer/orders/{id}/pay-advance   30% advance
 *   finalPayment()  POST /customer/orders/{id}/pay-final     70% final payment
 *
 * Which payment is allowed when (business rules 8.1 and 8.2):
 *   advance (30%)  only when the order is Accepted          -> after paying: Advance Paid
 *   final   (70%)  only when the order is Preview Approved  -> after paying: Fully Paid
 *
 * After paying, bKash sends the customer to PaymentCallbackController (routes/api.php),
 * which checks the payment and sends the customer back to My Orders.
 */
class PaymentController extends Controller
{
    /** 30% advance. */
    public function advance(Request $request, Order $order, BkashService $bkash): RedirectResponse
    {
        return $this->pay($request, $order, $bkash, Payment::TYPE_ADVANCE);
    }

    /** 70% final payment. */
    public function finalPayment(Request $request, Order $order, BkashService $bkash): RedirectResponse
    {
        return $this->pay($request, $order, $bkash, Payment::TYPE_FINAL);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /**
     * Creates a Pending payment of this type. The customer chooses how to pay (the "method" button):
     *   bkash  -> goes to the bKash page (the rest of this method)
     *   demo   -> goes to our own labelled demo page (no money), only when PAYMENT_DEMO=true
     *   cash   -> the payment waits until the admin confirms that the cash was received
     */
    private function pay(Request $request, Order $order, BkashService $bkash, string $type): RedirectResponse
    {
        // 1 + 2. Owner, status and "not paid already" checks (see canPay below).
        $error = $this->canPay($request, $order, $type);
        if ($error) {
            return back()->with('error', $error);
        }

        $method = $request->input('method', Payment::METHOD_BKASH);

        if ($method == Payment::METHOD_CASH || $method == Payment::METHOD_DEMO) {
            return $this->payOffline($order, $type, $method);
        }

        // 3. The bKash keys must be in the .env file.
        if (! $bkash->isConfigured()) {
            return back()->with('error', 'Online payment is not set up yet. Please try again later.');
        }

        // 4. An earlier payment may have gone through without us hearing about it. Ask bKash first.
        $message = $this->checkUnconfirmed($order, $type, $bkash);
        if ($message) {
            return back()->with($message[0], $message[1]);
        }

        // 5. Save a Pending payment with a unique transaction ID.
        $payment = $this->newPayment($order, $type);

        // 6. Ask bKash for a payment page, and remember bKash's own ID of this payment.
        try {
            $created = $bkash->createPayment($payment);
        } catch (RuntimeException $e) {
            report($e);
            $payment->markAsFailed(['error' => $e->getMessage()]);

            return back()->with('error', 'Could not open the payment page. Please try again.');
        }

        $payment->gateway_response = ['paymentId' => $created['paymentId']];
        $payment->save();

        // 7. Leave our website and go to the bKash payment page.
        return redirect()->away($created['url']);
    }

    /** Demo (our own labelled page, no money) or cash (the admin confirms later). No bKash is called here. */
    private function payOffline(Order $order, string $type, string $method): RedirectResponse
    {
        if ($method == Payment::METHOD_DEMO && ! config('services.demo_payment')) {
            return back()->with('error', 'Demo payment is switched off.');
        }

        // The customer changes the mind (cash, then demo): the earlier waiting cash/demo payment of this step is closed.
        $order->payments()->where('type', $type)->where('status', Payment::PENDING)
            ->whereIn('method', [Payment::METHOD_CASH, Payment::METHOD_DEMO])->get()
            ->each(fn (Payment $old) => $old->markAsFailed(['replaced' => true]));

        $payment = $this->newPayment($order, $type, $method);

        if ($method == Payment::METHOD_DEMO) {
            return redirect()->route('customer.payments.demo', $payment);
        }

        if ($method == Payment::METHOD_CASH) {
            Alert::sendToAdmins('Cash payment of order #'.$order->id.' is waiting for your confirmation.', route('admin.orders.show', $order, false));
        }

        return back()->with('success', 'Thank you! Please give '.number_format($payment->amount).' BDT to our office. We will confirm it here as soon as we receive it.');
    }

    /**
     * Payments where bKash did not answer when we took the money (see PaymentCallbackController).
     * Returns null when the customer may pay now, or [flash key, message] when they must not.
     */
    private function checkUnconfirmed(Order $order, string $type, BkashService $bkash): ?array
    {
        $payments = $order->payments()->where('type', $type)->where('status', Payment::PENDING)
            ->where('gateway_response->unconfirmed', true)->get();

        foreach ($payments as $payment) {
            try {
                $answer = $bkash->queryPayment($payment->gateway_response['paymentId']);
            } catch (RuntimeException $e) {
                return ['error', 'We are still checking your last payment with bKash. Please try again in a few minutes.'];
            }

            if ($answer && $bkash->matches($answer, $payment)) {
                $payment->markAsPaid($answer);

                return ['success', 'Your last bKash payment has been confirmed. You do not need to pay again.'];
            }

            $payment->markAsFailed(['answer' => $answer]); // bKash says: no money was taken
        }

        return null;
    }

    /** Returns an error message, or null when this customer may make this payment now. */
    private function canPay(Request $request, Order $order, string $type): ?string
    {
        // Only the owner of the order can pay for it.
        if ($order->customer_id != $request->user()->id) {
            abort(404);
        }

        // Business rule 8.1: the 30% advance only after the customer has accepted the offer.
        if ($type == Payment::TYPE_ADVANCE && $order->status != Order::ACCEPTED) {
            return 'This order is '.$order->status.'. The advance can be paid only after you accept the offer.';
        }

        // Business rule 8.2: the 70% final payment only after the customer has approved the preview.
        if ($type == Payment::TYPE_FINAL && $order->status != Order::PREVIEW_APPROVED) {
            return 'This order is '.$order->status.'. The final payment can be made only after you approve the preview.';
        }

        // Never take the same payment twice.
        $alreadyPaid = $order->payments()->where('type', $type)->where('status', Payment::PAID)->exists();
        if ($alreadyPaid) {
            return 'This payment has already been made.';
        }

        return null;
    }

    /**
     * Saves a Pending payment with a unique transaction ID, e.g. WDC-12-AB12CD34EF.
     * advance = 30% of the price, final = the other 70%.
     */
    private function newPayment(Order $order, string $type, string $method = Payment::METHOD_BKASH): Payment
    {
        $payment = new Payment();
        $payment->order_id = $order->id;
        $payment->type = $type;
        $payment->method = $method;
        if ($type == Payment::TYPE_ADVANCE) {
            $payment->amount = $order->advanceAmount();
        } else {
            $payment->amount = $order->finalAmount();
        }
        $payment->status = Payment::PENDING;
        $payment->transaction_id = 'WDC-'.$order->id.'-'.Str::upper(Str::random(10));
        $payment->save();

        return $payment;
    }
}

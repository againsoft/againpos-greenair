<?php

namespace App\Http\Controllers;

use App\Services\WhatsappInvoiceService;
use App\Transaction;
use App\WhatsappLog;
use Illuminate\Http\Request;

class WhatsappInvoiceController extends Controller
{
    public function __construct(
        protected WhatsappInvoiceService $whatsappService
    ) {}

    /**
     * Send invoice summary via WhatsApp Cloud API or return wa.me fallback URL.
     *
     * Query: invoice_id = transactions.id (sell invoice)
     */
    public function send(Request $request)
    {
        if (! auth()->user()->can('sell.view') && ! auth()->user()->can('direct_sell.access') && ! auth()->user()->can('view_own_sell_only')) {
            abort(403, 'Unauthorized action.');
        }

        $invoice_id = (int) $request->query('invoice_id', 0);
        if ($invoice_id < 1) {
            return response()->json([
                'success' => false,
                'msg' => __('lang_v1.whatsapp_invalid_invoice'),
            ], 422);
        }

        $business_id = (int) session()->get('user.business_id');

        $query = Transaction::where('business_id', $business_id)
            ->where('id', $invoice_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->where(function ($q) {
                $q->whereNull('is_quotation')->orWhere('is_quotation', 0);
            });

        if (! auth()->user()->can('sell.view') && ! auth()->user()->can('direct_sell.access') && auth()->user()->can('view_own_sell_only')) {
            $query->where('transactions.created_by', session()->get('user.id'));
        }

        $sell = $query->with([
            'contact',
            'sell_lines' => function ($q) {
                $q->whereNull('parent_sell_line_id');
            },
            'sell_lines.product',
            'sell_lines.variations',
            'sell_lines.variations.product_variation',
            'business',
        ])->first();

        if (empty($sell)) {
            return response()->json([
                'success' => false,
                'msg' => __('lang_v1.whatsapp_invoice_not_found'),
            ], 404);
        }

        if (empty($sell->contact_id) || empty($sell->contact)) {
            return response()->json([
                'success' => false,
                'msg' => __('lang_v1.whatsapp_no_customer'),
            ], 422);
        }

        $phone = $this->whatsappService->formatPhone($sell->contact->mobile ?: $sell->contact->alternate_number);
        if (empty($phone)) {
            return response()->json([
                'success' => false,
                'msg' => __('lang_v1.whatsapp_no_phone'),
            ], 422);
        }

        $already_sent = WhatsappLog::where('business_id', $business_id)
            ->where('invoice_id', $invoice_id)
            ->where('status', 'sent')
            ->exists();

        if ($already_sent) {
            return response()->json([
                'success' => false,
                'msg' => __('lang_v1.whatsapp_already_sent'),
            ], 409);
        }

        $common = session()->get('business.common_settings') ?? [];
        $access_token = trim((string) ($common['whatsapp_access_token'] ?? ''));
        $phone_number_id = trim((string) ($common['whatsapp_phone_number_id'] ?? ''));
        $business_name = $sell->business->name ?? session()->get('business.name', 'Green Air');

        $paid = $this->whatsappService->getPaidAmount($sell->id);
        $subtotal_lines = $this->whatsappService->sumLineSubtotals($sell);
        $invoice_total = (float) $sell->final_total;
        $current_due = max(0, round($invoice_total - $paid, 4));
        $previous_due = $this->whatsappService->getPreviousDue($business_id, (int) $sell->contact_id, $sell->id);
        $total_payable = round($previous_due + $current_due, 4);

        $message = $this->whatsappService->buildInvoiceMessage(
            $sell,
            $subtotal_lines,
            $paid,
            $current_due,
            $previous_due,
            $total_payable,
            $business_name
        );

        if ($access_token === '' || $phone_number_id === '') {
            $wa_url = 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
            $this->whatsappService->logAttempt(
                $business_id,
                $invoice_id,
                (int) $sell->contact_id,
                $phone,
                $message,
                'failed',
                __('lang_v1.whatsapp_api_not_configured_log')
            );

            return response()->json([
                'success' => true,
                'via' => 'wa_me',
                'open_url' => $wa_url,
                'msg' => __('lang_v1.whatsapp_open_in_browser'),
            ]);
        }

        $api = $this->whatsappService->sendCloudMessage($access_token, $phone_number_id, $phone, $message);
        if (! $api['ok']) {
            $this->whatsappService->logAttempt(
                $business_id,
                $invoice_id,
                (int) $sell->contact_id,
                $phone,
                $message,
                'failed',
                mb_substr($api['body'], 0, 65000)
            );

            return response()->json([
                'success' => false,
                'msg' => __('lang_v1.whatsapp_api_failed'),
                'detail' => mb_substr($api['body'], 0, 2000),
            ], 502);
        }

        $this->whatsappService->logAttempt(
            $business_id,
            $invoice_id,
            (int) $sell->contact_id,
            $phone,
            $message,
            'sent',
            mb_substr($api['body'], 0, 65000)
        );

        return response()->json([
            'success' => true,
            'via' => 'api',
            'msg' => __('lang_v1.whatsapp_sent_ok'),
        ]);
    }
}

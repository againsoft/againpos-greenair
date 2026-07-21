<?php

namespace App\Services;

use App\Transaction;
use App\TransactionSellLine;
use App\WhatsappLog;
use App\Utils\TransactionUtil;
use Illuminate\Support\Facades\Http;

class WhatsappInvoiceService
{
    private const MESSAGE_SEPARATOR = '--------------------------------------------------';

    /** Skip placeholder text from variation/product labels (e.g. default "DUMMY" in data). */
    private function isPlaceholderProductSegment(string $segment): bool
    {
        $t = trim($segment);

        return $t === '' || mb_strtolower($t, 'UTF-8') === 'dummy';
    }

    public function __construct(
        protected TransactionUtil $transactionUtil
    ) {}

    /**
     * Format phone for Bangladesh WhatsApp (E.164 digits without +).
     */
    public function formatPhone(?string $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '880')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '880'.substr($digits, 1);
        }

        return '880'.$digits;
    }

    /**
     * Sum of remaining due on other unpaid/partial sell invoices for the same customer.
     */
    public function getPreviousDue(int $business_id, int $contact_id, int $exclude_transaction_id): float
    {
        $rows = Transaction::where('business_id', $business_id)
            ->where('contact_id', $contact_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereIn('payment_status', ['due', 'partial'])
            ->where('id', '!=', $exclude_transaction_id)
            ->select('id', 'final_total')
            ->get();

        $sum = 0.0;
        foreach ($rows as $row) {
            $paid = (float) $this->transactionUtil->getTotalPaid($row->id);
            $due = (float) $row->final_total - $paid;
            if ($due > 0) {
                $sum += $due;
            }
        }

        return round($sum, 4);
    }

    /**
     * Remove duplicate hyphen-separated segments (e.g. "DUMMY - DUMMY" -> "DUMMY").
     * UTF-8 safe; case-insensitive comparison for adjacent duplicates.
     */
    public function collapseDuplicateHyphenSegments(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }

        $parts = preg_split('/\s*-\s*/u', $name) ?: [];
        $out = [];
        foreach ($parts as $p) {
            $p = trim((string) $p);
            if ($this->isPlaceholderProductSegment($p)) {
                continue;
            }
            $last = $out === [] ? null : $out[count($out) - 1];
            if ($last !== null && mb_strtolower($last, 'UTF-8') === mb_strtolower($p, 'UTF-8')) {
                continue;
            }
            $out[] = $p;
        }

        return $out === [] ? '' : implode(' - ', $out);
    }

    /**
     * Build one clean product label from product + variation fields (no duplicate consecutive names).
     */
    public function cleanProductDisplayName(TransactionSellLine $line): string
    {
        $productName = trim((string) (optional($line->product)->name ?? ''));
        $pv = trim((string) (optional(optional($line->variations)->product_variation)->name ?? ''));
        $vn = trim((string) (optional($line->variations)->name ?? ''));

        $chunks = [];
        foreach ([$productName, $pv, $vn] as $part) {
            if ($this->isPlaceholderProductSegment($part)) {
                continue;
            }
            $last = $chunks === [] ? null : $chunks[count($chunks) - 1];
            if ($last !== null && mb_strtolower($last, 'UTF-8') === mb_strtolower($part, 'UTF-8')) {
                continue;
            }
            $chunks[] = $part;
        }

        $joined = $chunks === [] ? '' : implode(' - ', $chunks);

        return $this->collapseDuplicateHyphenSegments($joined) ?: 'Item';
    }

    /**
     * Bangladeshi-style grouping (e.g. 22,22,500.00) with Taka symbol; UTF-8 safe.
     */
    public function formatBdtAmount(float $amount): string
    {
        if (extension_loaded('intl')) {
            $fmt = new \NumberFormatter('en_IN', \NumberFormatter::DECIMAL);
            $fmt->setAttribute(\NumberFormatter::FRACTION_DIGITS, 2);
            $fmt->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 2);
            $formatted = $fmt->format($amount);
            if ($formatted !== false) {
                return '৳ '.$formatted;
            }
        }

        return '৳ '.number_format($amount, 2, '.', ',');
    }

    /**
     * Quantity for message: integers without decimals, else trimmed decimals.
     */
    public function formatQuantityForMessage(float $qty): string
    {
        if (abs($qty - round($qty)) < 0.00001) {
            return (string) (int) round($qty);
        }

        return rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.');
    }

    public function isInvoiceFullyPaid(Transaction $sell, float $paid): bool
    {
        $total = round((float) $sell->final_total, 2);

        return $total > 0 && round($paid, 2) >= $total;
    }

    /**
     * Plain-text WhatsApp invoice (Green Air POS style): no emojis, aligned labels, BDT formatting.
     */
    public function buildInvoiceMessage(
        Transaction $sell,
        float $subtotal_lines,
        float $paid,
        float $current_due,
        float $previous_due,
        float $total_payable,
        string $business_name
    ): string {
        $banner = mb_strtoupper(trim($business_name) !== '' ? trim($business_name) : 'GREEN AIR', 'UTF-8');

        $date = $sell->transaction_date
            ? \Carbon\Carbon::parse($sell->transaction_date)->format('d/m/Y')
            : '';

        $product_lines = [];
        $n = 0;
        foreach ($sell->sell_lines as $line) {
            if (! empty($line->parent_sell_line_id)) {
                continue;
            }
            $qty = (float) $line->quantity - (float) ($line->quantity_returned ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $n++;
            $label = $this->cleanProductDisplayName($line);
            $line_total = $qty * (float) $line->unit_price_inc_tax;
            $product_lines[] = sprintf(
                '%d. %s x %s — %s',
                $n,
                $label,
                $this->formatQuantityForMessage($qty),
                $this->formatBdtAmount($line_total)
            );
        }

        $products_block = $product_lines !== []
            ? implode("\n", $product_lines)
            : '—';

        $lines = [];
        $lines[] = self::MESSAGE_SEPARATOR;
        $lines[] = '';
        $lines[] = $banner;
        $lines[] = '';
        $lines[] = 'Invoice No: '.($sell->invoice_no ?? '');
        $lines[] = 'Date: '.$date;
        $lines[] = '';
        $lines[] = 'Products:';
        $lines[] = $products_block;
        $lines[] = '';
        $lines[] = 'Subtotal: '.$this->formatBdtAmount($subtotal_lines);
        $lines[] = 'Paid Amount: '.$this->formatBdtAmount($paid);
        $lines[] = 'Current Due: '.$this->formatBdtAmount($current_due);

        if (round($previous_due, 2) > 0) {
            $lines[] = 'Previous Due: '.$this->formatBdtAmount($previous_due);
        }

        $lines[] = '';
        $lines[] = 'Total Payable: '.$this->formatBdtAmount($total_payable);
        $lines[] = '';

        if ($this->isInvoiceFullyPaid($sell, $paid)) {
            $lines[] = 'Status: Paid';
            $lines[] = '';
        }

        $lines[] = 'Thank you for your business.';
        $lines[] = '';
        $lines[] = $banner;
        $lines[] = '';
        $lines[] = self::MESSAGE_SEPARATOR;

        return implode("\n", $lines);
    }

    public function getPaidAmount(int $transaction_id): float
    {
        return (float) $this->transactionUtil->getTotalPaid($transaction_id);
    }

    public function sumLineSubtotals(Transaction $sell): float
    {
        $sum = 0.0;
        foreach ($sell->sell_lines as $line) {
            if (! empty($line->parent_sell_line_id)) {
                continue;
            }
            $qty = (float) $line->quantity - (float) ($line->quantity_returned ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $sum += $qty * (float) $line->unit_price_inc_tax;
        }

        return round($sum, 4);
    }

    public function sendCloudMessage(string $access_token, string $phone_number_id, string $to_e164_digits, string $body): array
    {
        $url = sprintf('https://graph.facebook.com/v18.0/%s/messages', $phone_number_id);

        $response = Http::withToken($access_token)
            ->acceptJson()
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'to' => $to_e164_digits,
                'type' => 'text',
                'text' => [
                    'body' => $body,
                ],
            ]);

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->body(),
        ];
    }

    public function logAttempt(
        int $business_id,
        int $invoice_id,
        ?int $customer_id,
        string $phone,
        string $message,
        string $status,
        ?string $response
    ): WhatsappLog {
        return WhatsappLog::create([
            'business_id' => $business_id,
            'invoice_id' => $invoice_id,
            'customer_id' => $customer_id,
            'phone' => $phone,
            'message' => $message,
            'status' => $status,
            'response' => $response,
            'created_at' => now(),
        ]);
    }
}

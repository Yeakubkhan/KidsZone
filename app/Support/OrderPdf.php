<?php

namespace App\Support;

use App\Models\Order;

/**
 * Dependency-free PDF generator for order invoices and delivery slips.
 * Produces valid A4 PDFs using only the PDF core fonts (Helvetica family),
 * so no Composer package is needed on the user's XAMPP install.
 */
class OrderPdf
{
    private const PAGE_W = 595.28; // A4 points
    private const PAGE_H = 841.89;
    private const MARGIN = 48.0;

    private const NAVY = [0.039, 0.165, 0.302];   // #0a2a4d
    private const ORANGE = [0.976, 0.451, 0.086]; // #f97316
    private const MUTED = [0.392, 0.455, 0.545];
    private const LIGHT = [0.965, 0.976, 0.988];
    private const GREEN = [0.086, 0.639, 0.29];
    private const DARK = [0.12, 0.16, 0.22];

    /** @var string[] content stream per page */
    private array $pages = [];

    private string $content = '';

    public static function invoice(Order $order): string
    {
        $order->loadMissing('items');
        $pdf = new self;
        $pdf->buildInvoice($order);

        return $pdf->render('Invoice '.$order->order_number);
    }

    public static function deliverySlip(Order $order): string
    {
        $order->loadMissing('items');
        $pdf = new self;
        $pdf->buildDeliverySlip($order);

        return $pdf->render('Delivery Slip '.$order->order_number);
    }

    // ---------------------------------------------------------------- invoice

    private function buildInvoice(Order $order): void
    {
        $this->newPage();
        $this->headerBand('INVOICE', $order->order_number);

        $y = 132.0;
        // Billed to (left)
        $this->text(self::MARGIN, $y, 'BILLED TO', 9, true, self::ORANGE);
        $y += 18;
        $this->text(self::MARGIN, $y, (string) $order->customer_name, 13, true, self::NAVY);
        $y += 16;
        foreach (array_filter([
            $order->phone ? 'Phone: '.$order->phone : null,
            $order->email,
        ]) as $line) {
            $this->text(self::MARGIN, $y, (string) $line, 10, false, self::DARK);
            $y += 14;
        }
        foreach ($this->wrap($this->fullAddress($order), 250, 10) as $line) {
            $this->text(self::MARGIN, $y, $line, 10, false, self::DARK);
            $y += 14;
        }
        $leftBottom = $y;

        // Order meta (right box)
        $boxX = 350.0;
        $boxW = self::PAGE_W - self::MARGIN - $boxX;
        $meta = [
            ['Order No', $order->order_number],
            ['Order Date', $order->created_at?->format('d M Y, h:i A') ?? '-'],
            ['Order Status', ucfirst((string) $order->status)],
            ['Payment', $order->payment_method_label],
            ['Payment Status', ucfirst((string) $order->payment_status)],
        ];
        if ($order->transaction_id) {
            $meta[] = ['TrxID', (string) $order->transaction_id];
        }
        $boxH = count($meta) * 17 + 16;
        $this->rect($boxX, 118, $boxW, $boxH, self::LIGHT);
        $my = 140.0;
        foreach ($meta as [$label, $value]) {
            $this->text($boxX + 12, $my, $label, 9.5, false, self::MUTED);
            $this->textRight($boxX + $boxW - 12, $my, (string) $value, 9.5, true, self::NAVY);
            $my += 17;
        }

        $y = max($leftBottom, 118 + $boxH) + 26;

        // Items table
        $cols = ['no' => self::MARGIN, 'product' => self::MARGIN + 28, 'qty' => 372.0, 'price' => 452.0, 'amount' => self::PAGE_W - self::MARGIN];
        $y = $this->invoiceTableHeader($y, $cols);
        $rowNo = 0;
        foreach ($order->items as $item) {
            $rowNo++;
            $lines = $this->wrap((string) $item->product_name, 282, 10);
            $rowH = max(22, count($lines) * 13 + 9);
            if ($y + $rowH > self::PAGE_H - 170) {
                $this->footerNote($order);
                $this->newPage();
                $this->headerBand('INVOICE (continued)', $order->order_number);
                $y = $this->invoiceTableHeader(132, $cols);
            }
            if ($rowNo % 2 === 0) {
                $this->rect(self::MARGIN - 6, $y - 14, self::PAGE_W - 2 * self::MARGIN + 12, $rowH, self::LIGHT);
            }
            $this->text($cols['no'], $y, (string) $rowNo, 10, false, self::MUTED);
            $ly = $y;
            foreach ($lines as $line) {
                $this->text($cols['product'], $ly, $line, 10, false, self::DARK);
                $ly += 13;
            }
            $this->textRight($cols['qty'], $y, (string) $item->quantity, 10, false, self::DARK);
            $this->textRight($cols['price'], $y, $this->money((float) $item->price), 10, false, self::DARK);
            $this->textRight($cols['amount'], $y, $this->money((float) $item->subtotal), 10, true, self::NAVY);
            $y += $rowH;
        }

        // Totals
        $y += 16;
        $this->line(340, $y - 14, self::PAGE_W - self::MARGIN, $y - 8, [0.85, 0.89, 0.93]);
        $totals = [
            ['Subtotal', $this->money((float) $order->subtotal), false],
        ];
        if ((float) $order->discount > 0) {
            $label = 'Discount'.($order->coupon_code ? ' ('.$order->coupon_code.')' : '');
            $totals[] = [$label, '-'.$this->money((float) $order->discount), false];
        }
        $totals[] = ['Delivery Charge', (float) $order->delivery_charge > 0 ? $this->money((float) $order->delivery_charge) : 'FREE', false];
        foreach ($totals as [$label, $value]) {
            $this->text(340, $y, $label, 10.5, false, self::MUTED);
            $this->textRight(self::PAGE_W - self::MARGIN, $y, $value, 10.5, false, self::DARK);
            $y += 17;
        }
        $this->rect(334, $y - 15, self::PAGE_W - self::MARGIN - 334 + 6, 26, [1.0, 0.945, 0.902]);
        $this->text(340, $y + 3, 'Grand Total', 12, true, self::NAVY);
        $this->textRight(self::PAGE_W - self::MARGIN, $y + 3, $this->money((float) $order->total), 13, true, self::ORANGE);
        $y += 44;

        if ($order->notes) {
            $this->text(self::MARGIN, $y, 'Order Note:', 10, true, self::NAVY);
            $y += 15;
            foreach ($this->wrap((string) $order->notes, self::PAGE_W - 2 * self::MARGIN, 10) as $line) {
                $this->text(self::MARGIN, $y, $line, 10, false, self::DARK);
                $y += 14;
            }
        }

        $this->footerNote($order);
    }

    private function invoiceTableHeader(float $y, array $cols): float
    {
        $this->rect(self::MARGIN - 6, $y - 16, self::PAGE_W - 2 * self::MARGIN + 12, 26, self::NAVY);
        $this->text($cols['no'], $y + 1, '#', 9.5, true, [1, 1, 1]);
        $this->text($cols['product'], $y + 1, 'Product', 9.5, true, [1, 1, 1]);
        $this->textRight($cols['qty'], $y + 1, 'Qty', 9.5, true, [1, 1, 1]);
        $this->textRight($cols['price'], $y + 1, 'Unit Price', 9.5, true, [1, 1, 1]);
        $this->textRight($cols['amount'], $y + 1, 'Amount', 9.5, true, [1, 1, 1]);

        return $y + 28;
    }

    private function footerNote(Order $order): void
    {
        $y = self::PAGE_H - 64;
        $this->line(self::MARGIN, $y - 16, self::PAGE_W - self::MARGIN, $y - 16, [0.85, 0.89, 0.93]);
        $this->text(self::MARGIN, $y, 'Thank you for shopping with '.ShopSettings::get('shop_name').'!', 10.5, true, self::NAVY);
        $this->text(self::MARGIN, $y + 15, 'Hotline: '.ShopSettings::get('hotline').'  |  '.ShopSettings::get('contact_email').'  |  '.ShopSettings::get('contact_address'), 9, false, self::MUTED);
        $this->textRight(self::PAGE_W - self::MARGIN, $y + 15, 'Page '.(count($this->pages) + 1), 9, false, self::MUTED);
    }

    // ----------------------------------------------------------- delivery slip

    private function buildDeliverySlip(Order $order): void
    {
        $this->newPage();
        $this->headerBand('DELIVERY SLIP', $order->order_number);

        $y = 136.0;
        $this->text(self::MARGIN, $y, 'Order No', 10, true, self::ORANGE);
        $this->text(self::MARGIN, $y + 34, (string) $order->order_number, 30, true, self::NAVY);
        $this->text(self::MARGIN, $y + 56, 'Placed: '.($order->created_at?->format('d M Y, h:i A') ?? '-').'   |   Status: '.ucfirst((string) $order->status), 10, false, self::MUTED);

        // Barcode-like bars derived from the order number
        $this->barcode(self::PAGE_W - self::MARGIN - 170, $y - 6, 170, 52, (string) $order->order_number);
        $this->textRight(self::PAGE_W - self::MARGIN, $y + 60, (string) $order->order_number, 9, false, self::MUTED);

        // Recipient box
        $y += 92;
        $boxH = 148.0;
        $this->rect(self::MARGIN - 6, $y - 24, self::PAGE_W - 2 * self::MARGIN + 12, $boxH, self::LIGHT);
        $this->rect(self::MARGIN - 6, $y - 24, 6, $boxH, self::ORANGE);
        $this->text(self::MARGIN + 10, $y, 'DELIVER TO', 9.5, true, self::ORANGE);
        $this->text(self::MARGIN + 10, $y + 30, (string) $order->customer_name, 21, true, self::NAVY);
        $this->text(self::MARGIN + 10, $y + 58, (string) $order->phone, 18, true, self::ORANGE);
        $ay = $y + 82;
        foreach ($this->wrap($this->fullAddress($order), self::PAGE_W - 2 * self::MARGIN - 24, 12) as $line) {
            $this->text(self::MARGIN + 10, $ay, $line, 12, false, self::DARK);
            $ay += 16;
        }
        $y += $boxH + 6;

        // Collect amount box
        $paid = $order->payment_status === 'paid';
        $collect = $paid ? 0.0 : (float) $order->total;
        $this->rect(self::MARGIN - 6, $y - 24, self::PAGE_W - 2 * self::MARGIN + 12, 74, $paid ? [0.91, 0.98, 0.93] : [1.0, 0.945, 0.902]);
        if ($paid) {
            $this->text(self::MARGIN + 10, $y + 8, 'PAID - collect Tk 0', 24, true, self::GREEN);
            $this->text(self::MARGIN + 10, $y + 32, 'Payment received via '.$order->payment_method_label.($order->transaction_id ? ' (TrxID: '.$order->transaction_id.')' : ''), 10.5, false, self::DARK);
        } else {
            $label = $order->payment_method === 'cod' ? 'COD - Collect from customer' : 'Collect from customer ('.$order->payment_method_label.' unpaid)';
            $this->text(self::MARGIN + 10, $y, $label, 11, true, self::MUTED);
            $this->text(self::MARGIN + 10, $y + 34, $this->money($collect), 30, true, self::ORANGE);
        }
        $y += 84;

        // Items checklist
        $this->text(self::MARGIN, $y, 'ITEMS ('.$order->items->sum('quantity').' pcs)', 11, true, self::NAVY);
        $y += 10;
        $this->line(self::MARGIN, $y, self::PAGE_W - self::MARGIN, $y, [0.85, 0.89, 0.93]);
        $y += 24;
        foreach ($order->items as $item) {
            $lines = $this->wrap((string) $item->product_name, 400, 11);
            $rowH = max(24, count($lines) * 14 + 8);
            if ($y + $rowH > self::PAGE_H - 190) {
                $this->newPage();
                $this->headerBand('DELIVERY SLIP (continued)', $order->order_number);
                $y = 140.0;
            }
            $this->strokeRect(self::MARGIN, $y - 11, 13, 13, self::MUTED);
            $ly = $y;
            foreach ($lines as $line) {
                $this->text(self::MARGIN + 24, $ly, $line, 11, false, self::DARK);
                $ly += 14;
            }
            $this->textRight(self::PAGE_W - self::MARGIN, $y, 'x '.$item->quantity, 12, true, self::NAVY);
            $y += $rowH;
        }

        if ($order->notes) {
            $y += 8;
            $this->text(self::MARGIN, $y, 'Note:', 10.5, true, self::NAVY);
            $y += 15;
            foreach ($this->wrap((string) $order->notes, self::PAGE_W - 2 * self::MARGIN, 10.5) as $line) {
                $this->text(self::MARGIN, $y, $line, 10.5, false, self::DARK);
                $y += 14;
            }
        }

        // Sender + signatures pinned near the bottom
        $sy = self::PAGE_H - 150;
        $this->line(self::MARGIN, $sy - 18, self::PAGE_W - self::MARGIN, $sy - 18, [0.85, 0.89, 0.93]);
        $this->text(self::MARGIN, $sy, 'From: '.ShopSettings::get('shop_name').', '.ShopSettings::get('contact_address'), 10.5, true, self::NAVY);
        $this->text(self::MARGIN, $sy + 15, 'Hotline: '.ShopSettings::get('hotline').'  |  '.ShopSettings::get('contact_email'), 9.5, false, self::MUTED);
        $sigY = self::PAGE_H - 78;
        $this->line(self::MARGIN, $sigY, self::MARGIN + 190, $sigY, self::MUTED);
        $this->text(self::MARGIN, $sigY + 16, 'Delivered by (signature)', 9.5, false, self::MUTED);
        $this->line(self::PAGE_W - self::MARGIN - 190, $sigY, self::PAGE_W - self::MARGIN, $sigY, self::MUTED);
        $this->text(self::PAGE_W - self::MARGIN - 190, $sigY + 16, 'Received by (signature)', 9.5, false, self::MUTED);
    }

    // ---------------------------------------------------------------- helpers

    private function headerBand(string $title, string $orderNumber): void
    {
        $this->rect(0, 0, self::PAGE_W, 88, self::NAVY);
        $this->rect(0, 88, self::PAGE_W, 6, self::ORANGE);
        $this->text(self::MARGIN, 44, (string) ShopSettings::get('shop_name'), 26, true, [1, 1, 1]);
        $this->text(self::MARGIN, 64, 'Happy Kids, Happy Shopping', 9.5, false, [0.75, 0.83, 0.93]);
        $this->textRight(self::PAGE_W - self::MARGIN, 44, $title, 20, true, [1, 1, 1]);
        $this->textRight(self::PAGE_W - self::MARGIN, 64, $orderNumber, 11, true, [1, 0.85, 0.7]);
    }

    private function fullAddress(Order $order): string
    {
        return implode(', ', array_filter([
            trim((string) $order->address),
            trim((string) $order->area),
            trim((string) $order->city),
        ]));
    }

    private function money(float $amount): string
    {
        return 'Tk '.number_format($amount, $amount == floor($amount) ? 0 : 2);
    }

    private function barcode(float $x, float $yTop, float $width, float $height, string $seed): void
    {
        $hash = hash('sha256', $seed);
        $cursor = $x;
        $i = 0;
        while ($cursor < $x + $width - 3) {
            $digit = hexdec($hash[$i % strlen($hash)]);
            $barW = 1.2 + ($digit % 4) * 0.9;
            if ($digit % 2 === 0) {
                $this->rect($cursor, $yTop, $barW, $height, self::NAVY);
            }
            $cursor += $barW + 1.4;
            $i++;
        }
    }

    /** @return string[] */
    private function wrap(string $text, float $maxWidth, float $size, bool $bold = false): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $this->sanitize($text)) ?? '');
        if ($text === '') {
            return [];
        }
        $lines = [];
        $current = '';
        foreach (explode(' ', $text) as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($this->textWidth($candidate, $size, $bold) <= $maxWidth || $current === '') {
                $current = $candidate;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private function textWidth(string $text, float $size, bool $bold = false): float
    {
        $width = 0.0;
        foreach (str_split($this->sanitize($text)) as $ch) {
            $width += match (true) {
                $ch === ' ' => 0.278,
                str_contains("ilj.,:;|'!()[]", $ch) => 0.30,
                str_contains('mwMW', $ch) => 0.86,
                ctype_digit($ch) => 0.556,
                ctype_upper($ch) => 0.68,
                $ch === '-' => 0.36,
                default => 0.50,
            };
        }

        return $width * $size * ($bold ? 1.04 : 1.0);
    }

    /** Convert to WinAnsi-safe text so Bangla/unicode input cannot corrupt the PDF. */
    private function sanitize(string $text): string
    {
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'WINDOWS-1252//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }
        $text = preg_replace('/[^\x20-\x7E\xA0-\xFF]/', '', $text) ?? '';
        // iconv turns untransliterable scripts (e.g. Bangla) into '????' runs; drop those.
        $text = preg_replace('/\?{2,}/', '', $text) ?? '';
        $text = preg_replace('/\s+/', ' ', $text) ?? '';

        $text = trim($text);
        if (preg_match('/^\((.*)\)$/', $text, $m)) {
            $text = trim($m[1]);
        }

        return $text;
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->sanitize($text));
    }

    private function newPage(): void
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
        }
        $this->content = '';
    }

    private function color(array $rgb, bool $fill = true): string
    {
        return sprintf('%.3F %.3F %.3F %s', $rgb[0], $rgb[1], $rgb[2], $fill ? 'rg' : 'RG');
    }

    /** $y is measured from the top of the page. */
    private function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = self::DARK): void
    {
        $font = $bold ? 'F2' : 'F1';
        $this->content .= sprintf(
            "BT /%s %.1F Tf %s 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $font, $size, $this->color($rgb), $x, self::PAGE_H - $y, $this->escape($text)
        );
    }

    private function textRight(float $xRight, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = self::DARK): void
    {
        $this->text($xRight - $this->textWidth($text, $size, $bold), $y, $text, $size, $bold, $rgb);
    }

    /** $yTop measured from top. */
    private function rect(float $x, float $yTop, float $w, float $h, array $rgb): void
    {
        $this->content .= sprintf("%s %.2F %.2F %.2F %.2F re f\n", $this->color($rgb), $x, self::PAGE_H - $yTop - $h, $w, $h);
    }

    private function strokeRect(float $x, float $yTop, float $w, float $h, array $rgb): void
    {
        $this->content .= sprintf("%s 1 w %.2F %.2F %.2F %.2F re S\n", $this->color($rgb, false), $x, self::PAGE_H - $yTop - $h, $w, $h);
    }

    private function line(float $x1, float $y1, float $x2, float $y2, array $rgb): void
    {
        $this->content .= sprintf(
            "%s 1 w %.2F %.2F m %.2F %.2F l S\n",
            $this->color($rgb, false), $x1, self::PAGE_H - $y1, $x2, self::PAGE_H - $y2
        );
    }

    private function render(string $title): string
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
            $this->content = '';
        }
        if ($this->pages === []) {
            $this->pages[] = '';
        }

        $objects = [];
        $pageCount = count($this->pages);
        // 1 Catalog, 2 Pages, 3 F1, 4 F2, then per page: Page + Contents
        $kids = [];
        for ($i = 0; $i < $pageCount; $i++) {
            $kids[] = (5 + $i * 2).' 0 R';
        }
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->pages as $i => $stream) {
            $pageObj = 5 + $i * 2;
            $contentObj = $pageObj + 1;
            $objects[$pageObj] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_W, self::PAGE_H, $contentObj
            );
            $objects[$contentObj] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }
        $infoObj = 5 + $pageCount * 2;
        $objects[$infoObj] = '<< /Title ('.$this->escape($title).') /Producer ('.$this->escape((string) ShopSettings::get('shop_name')).') >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        ksort($objects);
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num." 0 obj\n".$body."\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $maxObj = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxObj + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObj; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size ".($maxObj + 1)." /Root 1 0 R /Info ".$infoObj." 0 R >>\nstartxref\n".$xrefPos."\n%%EOF";

        return $pdf;
    }
}

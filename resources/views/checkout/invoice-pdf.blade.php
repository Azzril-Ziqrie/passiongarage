{{--
  HTML invoice PDF (dompdf). Markup & CSS sama dengan generateInvoicePDF() di generate-invoice.php lama.
  Variabel: $order (array), $items (list<array>), $currency, $logoTag (HTML), $brandName, $createdDate,
            $paymentStatus, $fulfillmentStatus, $fullAddress, $discount (?array{label, amount})
  $v = fn(mixed): string  → nilai ter-escape, '-' kalau kosong (dulu invoiceValue()).
--}}
@php
    $v = static function (mixed $value): string {
        $value = trim((string) $value);
        return $value !== '' ? htmlspecialchars($value) : '-';
    };
    $money = static fn (float $amount): string => ddFormatMoney($amount, $currency);
@endphp

    <!doctype html>
    <html>
    <head>
      <meta charset="utf-8">
      <style>
        * {
          box-sizing: border-box;
        }

        body {
          font-family: DejaVu Sans, Helvetica, sans-serif;
          font-size: 11px;
          color: #111;
          margin: 0;
          padding: 28px;
          background: #ffffff;
        }

        .invoice-wrap {
          width: 100%;
        }

        .topbar {
          border: 1px solid #e5e5e5;
          padding: 18px 20px;
          margin-bottom: 18px;
        }

        .brand-table {
          width: 100%;
          border-collapse: collapse;
        }

        .brand-table td {
          border: none;
          padding: 0;
          vertical-align: middle;
        }

        .brand-mark {
          font-size: 18px;
          font-weight: bold;
                              color: #111;
        }

        .brand-right {
          text-align: right;
        }

        .eyebrow {
          font-size: 10px;
                              color: #666;
          margin-bottom: 6px;
        }

        .invoice-title {
          font-size: 22px;
          font-weight: bold;
                              margin: 0 0 6px;
        }

        .invoice-subtitle {
          font-size: 11px;
          color: #444;
          margin: 0;
        }

        .section {
          border: 1px solid #e5e5e5;
          margin-bottom: 18px;
        }

        .section-head {
          padding: 10px 14px;
          border-bottom: 1px solid #e5e5e5;
          font-size: 10px;
                              color: #444;
          background: #fafafa;
          font-weight: bold;
        }

        .section-body {
          padding: 0;
        }

        table {
          width: 100%;
          border-collapse: collapse;
        }

        .info-table td {
          border: 1px solid #ececec;
          padding: 10px 12px;
          vertical-align: top;
        }

        .info-label {
          display: block;
          font-size: 9px;
                              color: #666;
          margin-bottom: 4px;
        }

        .info-value {
          font-size: 11px;
          color: #111;
          word-wrap: break-word;
        }

        .items-table th,
        .items-table td {
          border: 1px solid #ececec;
          padding: 10px 12px;
          vertical-align: top;
        }

        .items-table th {
          background: #f5f5f5;
          text-align: left;
          font-size: 10px;
                            }

        .items-table td {
          font-size: 11px;
        }

        .text-center {
          text-align: center;
        }

        .text-right {
          text-align: right;
        }

        .totals-wrap {
          width: 100%;
          margin-top: 14px;
        }

        .totals-table {
          width: 280px;
          margin-left: auto;
          border-collapse: collapse;
        }

        .totals-table td {
          border: 1px solid #ececec;
          padding: 10px 12px;
          font-size: 11px;
        }

        .totals-table .label {
          background: #fafafa;
        }

        .totals-table tr.grand td {
          font-weight: bold;
          font-size: 12px;
          background: #f5f5f5;
        }

        .footer-note {
          margin-top: 20px;
          border: 1px solid #e5e5e5;
          padding: 12px 14px;
          font-size: 10px;
          color: #444;
          line-height: 1.6;
        }
      </style>
    </head>
    <body>
      <div class="invoice-wrap">
        <div class="topbar">
          <table class="brand-table">
            <tr>
              <td>
                {!! $logoTag !!}
              </td>
              <td class="brand-right">
                                <div class="invoice-title">Invoice</div>
                <p class="invoice-subtitle">Thank you for shopping with {{ $brandName }}.</p>
              </td>
            </tr>
          </table>
        </div>

        <div class="section">
          <div class="section-head">Invoice & Order Information</div>
          <div class="section-body">
            <table class="info-table">
              <tr>
                <td width="25%">
                  <span class="info-label">Order Number</span>
                  <div class="info-value">{!! $v($order['order_number'] ?? '') !!}</div>
                </td>
                <td width="25%">
                  <span class="info-label">Invoice Date</span>
                  <div class="info-value">{!! $v($createdDate) !!}</div>
                </td>
                <td width="25%">
                  <span class="info-label">Payment Status</span>
                  <div class="info-value">{!! $v($paymentStatus) !!}</div>
                </td>
                <td width="25%">
                  <span class="info-label">Fulfillment Status</span>
                  <div class="info-value">{!! $v($fulfillmentStatus) !!}</div>
                </td>
              </tr>
            </table>
          </div>
        </div>

        <div class="section">
          <div class="section-head">Customer Information</div>
          <div class="section-body">
            <table class="info-table">
              <tr>
                <td width="50%">
                  <span class="info-label">Full Name</span>
                  <div class="info-value">{!! $v($order['full_name'] ?? '') !!}</div>
                </td>
                <td width="50%">
                  <span class="info-label">Email</span>
                  <div class="info-value">{!! $v($order['email'] ?? '') !!}</div>
                </td>
              </tr>
              <tr>
                <td width="50%">
                  <span class="info-label">Phone</span>
                  <div class="info-value">{!! $v($order['phone'] ?? '') !!}</div>
                </td>
                <td width="50%">
                  <span class="info-label">Shipping Address</span>
                  <div class="info-value">{!! $v($fullAddress) !!}</div>
                </td>
              </tr>
            </table>
          </div>
        </div>

        <div class="section">
          <div class="section-head">Order Items</div>
          <div class="section-body">
            <table class="items-table">
              <thead>
                <tr>
                  <th width="36%">Product</th>
                  <th width="16%">Size</th>
                  <th width="12%" class="text-center">Qty</th>
                  <th width="18%" class="text-right">Price</th>
                  <th width="18%" class="text-right">Line Total</th>
                </tr>
              </thead>
              <tbody>
@foreach ($items as $item)
                <tr>
                  <td>{!! $v($item['product_name'] ?? '') !!}</td>
                  <td>{!! $v($item['size_name'] ?? '') !!}</td>
                  <td class="text-center">{{ (int) ($item['quantity'] ?? 0) }}</td>
                  <td class="text-right">{!! $money((float) ($item['price'] ?? 0)) !!}</td>
                  <td class="text-right">{!! $money((float) ($item['line_total'] ?? 0)) !!}</td>
                </tr>
@endforeach
              </tbody>
            </table>

            <div class="totals-wrap">
              <table class="totals-table">
                <tr>
                  <td class="label">Subtotal</td>
                  <td class="text-right">{!! $money((float) ($order['subtotal'] ?? 0)) !!}</td>
                </tr>
                <tr>
                  <td class="label">Shipping</td>
                  <td class="text-right">{!! ($order['courier_code'] ?? '') === \App\Services\ShippingService::BILLED_LATER_COURIER ? e(\App\Services\ShippingService::BILLED_LATER_LABEL) : $money((float) ($order['shipping_cost'] ?? 0)) !!}</td>
                </tr>
@if ($discount !== null)
<tr>
                  <td class="label">{{ $discount['label'] }}</td>
                  <td class="text-right">-{!! $money($discount['amount']) !!}</td>
                </tr>
@endif
                <tr class="grand">
                  <td>Grand Total</td>
                  <td class="text-right">{!! $money((float) ($order['grand_total'] ?? 0)) !!}</td>
                </tr>
              </table>
            </div>
          </div>
        </div>

        <div class="footer-note">
          This invoice was generated automatically by {{ $brandName }}. Please keep this document for your payment and order reference.
        </div>
      </div>
    </body>
    </html>

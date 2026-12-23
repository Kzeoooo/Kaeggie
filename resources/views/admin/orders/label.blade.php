<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label Pengiriman #{{ $order->number }} — Kaeggie</title>
    <style>
        body { font-family: Arial, sans-serif; color: #222; margin: 0; padding: 24px; background: #fff; }
        .label { max-width: 520px; margin: 0 auto; border: 2px solid #222; border-radius: 12px; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #222; padding-bottom: 12px; margin-bottom: 14px; }
        .section { margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px dashed #999; }
        .section:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .muted { font-size: 11px; color: #555; text-transform: uppercase; letter-spacing: .05em; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 6px; }
        th, td { text-align: left; padding: 4px 0; border-bottom: 1px solid #eee; }
        .print-btn { display: block; max-width: 520px; margin: 16px auto 0; text-align: right; }
        .print-btn button { padding: 10px 18px; background: #d6006f; color: #fff; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; }
        @media print { .print-btn { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="label">
        <div class="header">
            <div>
                <div style="font-size:20px;font-weight:bold;">KAEGGIE</div>
                <div class="muted">Asal: {{ config('shipping.origin', 'Jakarta') }}</div>
            </div>
            <div style="text-align:right;">
                <div style="font-weight:bold;">{{ $order->shipping_courier ?: 'JNE' }} {{ $order->shipping_service_name ?: ($order->shipping_service ?: 'REG') }}</div>
                <div style="font-size:12px;">Order #{{ $order->number }}</div>
            </div>
        </div>

        <div class="section">
            <div class="muted">Penerima</div>
            <div style="font-size:16px;font-weight:bold;margin-top:2px;">{{ $order->recipient_name }}</div>
            <div style="font-size:13px;margin-top:2px;">Telp: {{ $order->phone ?: '-' }}</div>
            <div style="font-size:13px;margin-top:4px;line-height:1.4;">{{ $order->address }}</div>
            @if($order->destination_area_name)
                <div style="font-size:12px;margin-top:2px;font-weight:bold;">{{ $order->destination_area_name }}</div>
            @endif
            @if($order->destination_postal_code)
                <div style="font-size:12px;">Kode Pos: {{ $order->destination_postal_code }}</div>
            @endif
        </div>

        <div class="section">
            <div class="muted">Isi Paket &amp; Berat</div>
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th style="text-align:right;">Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name ?? 'Produk' }} @if($item->variant_name) ({{ $item->variant_name }}) @endif</td>
                            <td style="text-align:right;">{{ $item->quantity }}x</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="font-size:13px;font-weight:bold;margin-top:8px;">
                Berat Paket: {{ $order->shipping_weight_g ? number_format($order->shipping_weight_g / 1000, 2, ',', '.') . ' kg (' . $order->shipping_weight_g . ' g)' : '-' }}
            </div>
        </div>

        @if($order->tracking_number)
            <div class="section">
                <div class="muted">Nomor Resi</div>
                <div style="font-size:16px;font-family:monospace;font-weight:bold;margin-top:2px;">{{ $order->tracking_number }}</div>
            </div>
        @endif
    </div>

    <div class="print-btn">
        <button type="button" onclick="window.print()">Cetak Label</button>
    </div>
</body>
</html>

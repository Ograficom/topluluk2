@php $tl = fn ($x) => \App\Support\ShopOrders::money((float) $x); @endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Siparişin alındı</title>
    <style>
        @media screen and (max-width: 600px) {
            .og-shell { padding: 0 0 24px !important; }
            .og-card { padding: 20px 16px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#f2f2f2;font-family:Roboto,Arial,sans-serif;color:#111">
<div class="og-shell" style="padding:24px;background:#f2f2f2">
<div class="og-card" style="max-width:560px;margin:0 auto;background:#fff;border-radius:20px;padding:24px">
    <h1 style="margin:0 0 6px;font-size:20px">Siparişin alındı</h1>
    <p style="margin:0 0 16px;color:#595959">Sipariş kodu <b style="color:#111">{{ $order->reference }}</b> · {{ $order->created_at?->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}</p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;font-size:14px">
        @foreach ($order->items as $item)
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #e5e5e5">{{ $item->name }} × {{ $item->quantity }}</td>
                <td style="padding:8px 0;border-bottom:1px solid #e5e5e5;text-align:right;white-space:nowrap">{{ $tl($item->line_total) }}</td>
            </tr>
        @endforeach
        @if ((float) $order->discount > 0)
            <tr><td style="padding:8px 0;color:#595959">İndirim</td><td style="padding:8px 0;text-align:right;color:#30B03D">−{{ $tl($order->discount) }}</td></tr>
        @endif
        <tr><td style="padding:10px 0;font-weight:600">Toplam (KDV dahil)</td><td style="padding:10px 0;text-align:right;font-weight:600">{{ $tl($order->total) }}</td></tr>
    </table>

    <div style="margin:16px 0;padding:14px 16px;border-radius:14px;background:#FFF2D2;font-size:14px;line-height:21px">
        <b>Ödeme: havale ya da EFT</b><br>
        Açıklamaya ödeme kodunu yaz: <b>{{ $order->reference }}</b><br>
        @if ($bank['ready'])
            Alıcı: {{ $bank['name'] }}@if (filled($bank['bank'])) · {{ $bank['bank'] }}@endif<br>
            IBAN: <b>{{ $bank['iban'] }}</b><br>
        @endif
        Ödemen görülünce siparişin hazırlanır, sitede bildirim gelir.
    </div>

    <p style="margin:0 0 4px;font-size:14px"><b>Teslimat</b></p>
    <p style="margin:0 0 16px;font-size:14px;color:#595959">{{ $order->customer_name }} · {{ $order->customer_phone }}<br>{{ $order->fullAddress() }}</p>

    <p style="margin:0 0 16px"><a href="{{ route('shop.orders.show', $order->reference) }}" style="display:inline-block;padding:10px 18px;border-radius:40px;background:#0B5DD7;color:#fff;text-decoration:none;font-weight:500">Siparişi gör</a></p>

    <hr style="border:0;border-top:1px solid #e5e5e5;margin:20px 0">
    <p style="margin:0 0 8px;font-size:13px;color:#595959">Siparişi verirken onayladığın metinlerin kopyası:</p>
    <div style="font-size:12px;line-height:18px;color:#333;white-space:normal">{!! nl2br(e($order->pre_information)) !!}</div>
    <hr style="border:0;border-top:1px solid #e5e5e5;margin:16px 0">
    <div style="font-size:12px;line-height:18px;color:#333">{!! nl2br(e($order->contract)) !!}</div>
</div>
</div>
</body>
</html>

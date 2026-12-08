{{-- Yönetim paneli: Shop siparişi detayı (Shop siparişleri > Detay). --}}
@php $tl = fn ($x) => \App\Support\ShopOrders::money((float) $x); @endphp
<div style="display:grid;gap:16px;font-size:14px">
    <table style="width:100%;border-collapse:collapse">
        @foreach ($order->items as $item)
            <tr>
                <td style="padding:6px 0;border-bottom:1px solid rgba(127,127,127,.2)">{{ $item->name }} <span style="opacity:.7">× {{ $item->quantity }}</span></td>
                <td style="padding:6px 0;border-bottom:1px solid rgba(127,127,127,.2);text-align:right;white-space:nowrap">{{ $tl($item->line_total) }}</td>
            </tr>
        @endforeach
        @if ((float) $order->discount > 0)
            <tr><td style="padding:6px 0;opacity:.7">İndirim</td><td style="padding:6px 0;text-align:right">−{{ $tl($order->discount) }}</td></tr>
        @endif
        <tr><td style="padding:8px 0;font-weight:600">Toplam</td><td style="padding:8px 0;text-align:right;font-weight:600">{{ $tl($order->total) }}</td></tr>
    </table>
    <div>
        <div style="font-weight:600;margin-bottom:4px">Teslimat</div>
        <div>{{ $order->customer_name }} · {{ $order->customer_phone }}@if ($order->customer_email) · {{ $order->customer_email }}@endif</div>
        <div style="opacity:.8">{{ $order->fullAddress() }}@if ($order->postal_code) · {{ $order->postal_code }}@endif</div>
    </div>
    <div style="opacity:.8">
        Sipariş: {{ $order->created_at?->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}
        @if ($order->paid_at) · Ödendi: {{ $order->paid_at->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}@endif
        @if ($order->shipped_at) · Kargo: {{ $order->shipped_at->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}@endif
        @if ($order->cancelled_at) · İptal: {{ $order->cancelled_at->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}@endif
    </div>
    @if ($order->admin_note)
        <div><span style="font-weight:600">Not:</span> {{ $order->admin_note }}</div>
    @endif
    <details>
        <summary style="cursor:pointer;font-weight:600">Onaylanan metinler ({{ $order->legal_accepted_at?->timezone('Europe/Istanbul')->format('d.m.Y H:i') }}, {{ $order->legal_accepted_ip }})</summary>
        <div style="margin-top:8px;font-size:12px;line-height:18px">{!! nl2br(e($order->pre_information)) !!}</div>
        <hr style="margin:10px 0;opacity:.3">
        <div style="font-size:12px;line-height:18px">{!! nl2br(e($order->contract)) !!}</div>
    </details>
</div>

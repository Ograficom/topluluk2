{{-- Mağaza siparişi alındı (App\Mail\ShopOrderPlaced). Sözleşme metinlerinin kalıcı kopyasını da taşır. --}}
@php
    $heroImage = 'siparis.png';
    $tl = fn ($x) => \App\Support\ShopOrders::money((float) $x);
    $cell = 'padding:12px 0;border-bottom:1px solid #E5E5E5;font-size:15px;line-height:22px;';
@endphp
@extends('emails.layouts.ografi-kapak')

@section('title', 'Siparişin alındı')
@section('preheader', 'Sipariş kodu '.$order->reference.' · Toplam '.$tl($order->total))
@section('eyebrow', 'Mağaza')
@section('hero_title', 'Siparişin alındı')
@section('hero_text', 'Sipariş kodu '.$order->reference.' · '.$order->created_at?->timezone('Europe/Istanbul')->format('d.m.Y H:i'))
@section('footer_note', 'Bu e-postayı mağazadan sipariş verdiğin için alıyorsun.')

@section('content')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;">
        @foreach ($order->items as $item)
            <tr>
                <td class="og-step og-ink" valign="top" style="{{ $cell }}color:#000000;">{{ $item->name }} × {{ $item->quantity }}</td>
                <td class="og-step og-ink" valign="top" align="right" style="{{ $cell }}padding-left:12px;white-space:nowrap;color:#000000;">{{ $tl($item->line_total) }}</td>
            </tr>
        @endforeach
        @if ((float) $order->discount > 0)
            <tr>
                <td class="og-step og-muted" style="{{ $cell }}color:#595959;">İndirim</td>
                <td class="og-step" align="right" style="{{ $cell }}padding-left:12px;white-space:nowrap;color:#30B03D;">−{{ $tl($order->discount) }}</td>
            </tr>
        @endif
        <tr>
            <td class="og-ink" style="padding:14px 0;font-size:17px;line-height:24px;font-weight:700;color:#000000;">Toplam (KDV dahil)</td>
            <td class="og-ink" align="right" style="padding:14px 0 14px 12px;font-size:17px;line-height:24px;font-weight:700;white-space:nowrap;color:#000000;">{{ $tl($order->total) }}</td>
        </tr>
    </table>

    <x-mail.notice tone="warning" title="Ödeme: havale ya da EFT">
        Açıklamaya ödeme kodunu yaz: <b style="white-space:nowrap;">{{ $order->reference }}</b><br>
        @if ($bank['ready'])
            Alıcı: {{ $bank['name'] }}@if (filled($bank['type'])) ({{ $bank['type'] }})@endif@if (filled($bank['bank'])) · {{ $bank['bank'] }}@endif<br>
            IBAN: <b>{{ $bank['iban'] }}</b><br>
        @endif
        Ödemen görülünce siparişin hazırlanır, sitede bildirim gelir.
    </x-mail.notice>

    <x-mail.panel title="Teslimat">
        <x-mail.panel-row label="Alıcı">{{ $order->customer_name }} · {{ $order->customer_phone }}</x-mail.panel-row>
        <x-mail.panel-row label="Adres" :last="true">{{ $order->fullAddress() }}</x-mail.panel-row>
    </x-mail.panel>

    <x-mail.button :url="route('shop.orders.show', $order->reference)">Siparişi gör</x-mail.button>

    <x-mail.divider />
    <p class="og-muted" style="margin:0 0 8px;font-size:13px;line-height:20px;color:#595959;">Siparişi verirken onayladığın metinlerin kopyası:</p>
    <div class="og-ink" style="font-size:12px;line-height:18px;color:#333333;word-break:break-word;">{!! nl2br(e($order->pre_information)) !!}</div>
    <x-mail.divider />
    <div class="og-ink" style="font-size:12px;line-height:18px;color:#333333;word-break:break-word;">{!! nl2br(e($order->contract)) !!}</div>
@endsection

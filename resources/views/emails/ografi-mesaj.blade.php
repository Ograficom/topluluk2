{{--
    Genel amaçlı OgraFi e-postası. App\Mail\OgrafiMail ile kullanılır; değişkenlerin hepsi isteğe bağlıdır:
    $heading, $eyebrow, $greeting, $introLines[], $panelTitle, $panelRows[etiket => değer], $actionText, $actionUrl,
    $actionVariant, $outroLines[], $footerNote, $preheader, $subjectLine
--}}
@php $heroImage = 'genel.png'; @endphp
@extends('emails.layouts.ografi-kapak')

@section('title', $subjectLine ?? ($heading ?? 'OgraFi'))
@section('preheader', $preheader ?? ($introLines[0] ?? ''))
@if (! empty($eyebrow))
    @section('eyebrow', $eyebrow)
@endif
@if (! empty($footerNote))
    @section('footer_note', $footerNote)
@endif
@section('hero_title', $heading ?? ($subjectLine ?? 'OgraFi'))

@section('content')
    @if (! empty($greeting))
        <x-mail.text>{{ $greeting }}</x-mail.text>
    @endif

    @foreach ($introLines ?? [] as $line)
        <x-mail.text :muted="true">{{ $line }}</x-mail.text>
    @endforeach

    @if (! empty($panelRows))
        <x-mail.panel :title="$panelTitle ?? null">
            @foreach ($panelRows as $label => $value)
                <x-mail.panel-row :label="$label" :last="$loop->last">{{ $value }}</x-mail.panel-row>
            @endforeach
        </x-mail.panel>
    @endif

    @if (! empty($actionUrl) && ! empty($actionText))
        <x-mail.button :url="$actionUrl" :variant="$actionVariant ?? 'primary'">{{ $actionText }}</x-mail.button>
    @endif

    @foreach ($outroLines ?? [] as $line)
        <x-mail.text :muted="true" :small="true">{{ $line }}</x-mail.text>
    @endforeach

    @if (! empty($actionUrl) && ! empty($actionText))
        <x-mail.divider />
        <x-mail.link-fallback :url="$actionUrl" />
    @endif
@endsection

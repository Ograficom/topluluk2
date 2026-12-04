@php($customReaction = \App\Support\CustomReactions::catalog()[$emoji] ?? null)
<i class="emo">@if ($customReaction && $customReaction['url'])<img class="r6-custom-reaction" src="{{ $customReaction['url'] }}" alt="{{ $customReaction['name'] }}" loading="lazy">@elseif ($customReaction){{ $customReaction['symbol'] ?: '◇' }}@else{{ $emoji }}@endif</i>

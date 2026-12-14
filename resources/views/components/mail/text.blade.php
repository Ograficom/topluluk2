@props(['muted' => false, 'small' => false])
<p class="{{ $muted ? 'og-muted' : 'og-ink' }}" style="margin:0 0 16px;font-size:{{ $small ? '13px' : '15px' }};line-height:{{ $small ? '20px' : '24px' }};color:{{ $muted ? '#595959' : '#000000' }};">{{ $slot }}</p>

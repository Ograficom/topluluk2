<div class="feed-toolbar"><form action="{{ route('home.preview') }}"><input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="q" value="{{ $search }}"><select name="period" aria-label="Tarih filtresi" onchange="this.form.submit()">@foreach([''=>'Tüm zamanlar','day'=>'Bugün','week'=>'Bu hafta','month'=>'Bu ay'] as $key=>$label)<option value="{{ $key }}" @selected(($period??'')===$key)>{{ $label }}</option>@endforeach</select></form>@if($search)<a href="{{ route('home.preview') }}">Aramayı temizle ×</a>@endif</div>
@if($posts->isNotEmpty())
<section class="box digest-box news_widget" aria-label="Akış özeti">
@foreach($posts->take(4) as $item)<a class="digest-line" href="{{ route('posts.show',$item) }}">{{ $item->title }} <span><x-repost-icon name="comment" size="13"/> {{ number_format($item->comments_count ?? 0) }}</span></a>@endforeach
@if($posts->count()>4)<details class="digest-more"><summary>Daha fazlasını göster <span>⌄</span></summary>@foreach($posts->skip(4) as $item)<a class="digest-line" href="{{ route('posts.show',$item) }}">{{ $item->title }} <span><x-repost-icon name="comment" size="13"/> {{ number_format($item->comments_count ?? 0) }}</span></a>@endforeach</details>@endif
</section>
@endif

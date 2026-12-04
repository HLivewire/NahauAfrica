@foreach($stories as $s)
<div class="nx-bento-item nx-bento-item--{{ $s->section }}">
    @include('nahau.partials.card')
</div>
@endforeach

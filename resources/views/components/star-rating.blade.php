@props(['value', 'sample' => false])
<span class="star-rating" role="img" aria-label="{{ $sample ? 'Sample rating: ' : 'Student rating: ' }}{{ $value }} out of 5">
@foreach(range(1,5) as $star)
<svg class="rating-star {{ $star > $value ? 'rating-star-empty' : '' }}" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m12 2.8 2.84 5.75 6.35.92-4.6 4.48 1.08 6.32L12 17.29l-5.67 2.98 1.08-6.32-4.6-4.48 6.35-.92Z"/></svg>
@endforeach
<span aria-hidden="true">{{ $value }} / 5{{ $sample ? ' · Sample rating' : '' }}</span>
</span>

<article class="lawyer-card">
    <div class="lawyer-photo-wrap">
        <img class="lawyer-photo" src="{{ $lawyer->photo_url ?: 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=760&q=85' }}" alt="Portrait of {{ $lawyer->name }}" loading="lazy">
        @if ($lawyer->is_demo)<span class="demo-pill">{{ __('app.ui.demo_profile') }}</span>@endif
    </div>
    <div class="lawyer-card-body">
        <div class="lawyer-card-title"><div><p class="lawyer-specialty">{{ __('app.specialties.' . Illuminate\Support\Str::slug($lawyer->specialization)) }}</p><h3>{{ $lawyer->name }}</h3></div>
            @if ($lawyer->verified_at)<span class="verified-badge" title="{{ __('app.ui.credentials_reviewed') }}">✓ {{ __('app.ui.verified') }}</span>@endif
        </div>
        <p class="lawyer-role">{{ $lawyer->title }}</p>
        <div class="lawyer-facts"><span>⌖ {{ $lawyer->city }}</span><span>{{ __('app.ui.profile_years', ['years' => $lawyer->years_experience]) }}</span><span>{{ implode(', ', $lawyer->languages ?? []) }}</span></div>
        <p class="lawyer-summary">{{ $lawyer->summary }}</p>
        <div class="lawyer-card-bottom"><span class="lawyer-price">@if ($lawyer->consultation_fee !== null){{ __('app.ui.fee_from', ['fee' => number_format($lawyer->consultation_fee)]) }}@else {{ __('app.ui.fee_not_listed') }} @endif</span>
            <div class="card-action-row"><a class="text-link" href="{{ route('lawyers.show', $lawyer) }}">{{ __('app.directory.view_profile') }} <span aria-hidden="true">→</span></a><a class="card-book-link" href="{{ route('consultations.create', $lawyer) }}">{{ __('app.directory.book_consultation') }}</a></div>
        </div>
    </div>
</article>

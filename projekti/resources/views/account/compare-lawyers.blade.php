@extends('layouts.app')

@section('title', __('app.saved_lawyers') . ' — ' . __('app.brand'))

@section('content')
<section class="page-hero page-hero-soft">
    <div class="container">
        <p class="eyebrow">{{ __('app.saved_lawyers') }}</p>
        <h1>{{ __('app.saved_lawyers') }}<em>.</em></h1>
        <p>{{ __('app.ui.compare_saved') }}</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="comparison-table-wrap">
            @if ($lawyers->isEmpty())
                <div class="empty-state">
                    <h3>{{ __('app.directory.empty') }}</h3>
                    <p>{{ __('app.directory.empty_message') }}</p>
                    <a class="button button-gold" href="{{ route('lawyers.index') }}">{{ __('app.find_lawyer') }}</a>
                </div>
            @else
                <table class="comparison-table">
                    <thead>
                        <tr>
                            <th>{{ __('app.ui.profile') }}</th>
                            @foreach ($lawyers as $lawyer)
                                <th>{{ $lawyer->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ __('app.ui.specialization') }}</td>
                            @foreach ($lawyers as $lawyer)
                                <td>{{ __('app.specialties.' . Illuminate\Support\Str::slug($lawyer->specialization)) }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <td>{{ __('app.ui.location') }}</td>
                            @foreach ($lawyers as $lawyer)
                                <td>{{ $lawyer->city }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <td>{{ __('app.ui.experience') }}</td>
                            @foreach ($lawyers as $lawyer)
                                <td>{{ __('app.ui.years_experience', ['years' => $lawyer->years_experience]) }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <td>{{ __('app.ui.consultation') }}</td>
                            @foreach ($lawyers as $lawyer)
                                <td>{{ $lawyer->consultation_fee !== null ? '$' . number_format($lawyer->consultation_fee) : __('app.ui.fee_not_listed') }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</section>
@endsection

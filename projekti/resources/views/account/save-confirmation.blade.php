@extends('layouts.app')

@section('title', __('app.ui.save_lawyer') . ' — ' . __('app.brand'))

@section('content')
<section class="section save-confirm-section"><div class="container narrow-container"><div class="form-card save-confirm-card"><p class="eyebrow">{{ __('app.ui.save_confirmation_title') }}</p><h1>{{ __('app.ui.save_confirmation_question', ['name' => $lawyer->name]) }}</h1><p>{{ __('app.ui.save_confirmation_copy') }}</p><form method="POST" action="{{ route('lawyers.save', $lawyer) }}">@csrf<button class="button button-dark" type="submit">{{ __('app.ui.save_lawyer') }} <span aria-hidden="true">♡</span></button><a class="text-link" href="{{ route('lawyers.show', $lawyer) }}">{{ __('app.ui.cancel') }}</a></form></div></div></section>
@endsection

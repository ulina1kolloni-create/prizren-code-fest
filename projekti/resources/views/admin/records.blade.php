@extends('admin.layout')

@php
    $sectionText = __('admin.sections.'.$section);
    $pageTitle = $sectionText['title'];
    $heading = $sectionText['heading'];
    $description = $sectionText['description'];
@endphp

@section('title', $pageTitle)
@section('heading', $heading)

@section('content')
    <div class="admin-page-intro">
        <div><p>{{ strtoupper($heading) }}</p><h2>{{ $description }}</h2><span>{{ __('admin.labels.records_found', ['count' => number_format($records->total())]) }}</span></div>
        @if (in_array($section, ['lawyers', 'clients', 'appointments', 'verifications'], true) && auth()->user()->hasAdminPermission('reports'))
            <a class="admin-button admin-button-outline" href="{{ route('admin.reports.export', ['type' => $section === 'verifications' ? 'verifications' : $section]) }}">{{ __('admin.labels.export_csv') }} <span>↓</span></a>
        @endif
    </div>

    @if (in_array($section, ['lawyers', 'clients', 'appointments', 'verifications'], true))
        <form class="admin-filter-bar" method="GET">
            @if ($section !== 'verifications')
                <label class="admin-search"><span>⌕</span><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('admin.labels.search_name_email') }}" aria-label="{{ __('admin.labels.search_records') }}"></label>
            @endif
            @if ($section === 'lawyers')
                <select name="specialization" aria-label="{{ __('admin.labels.all_specializations') }}"><option value="">{{ __('admin.labels.all_specializations') }}</option>@foreach ($specializations as $specialization)<option value="{{ $specialization->name }}" @selected(($filters['specialization'] ?? '') === $specialization->name)>{{ __('app.specialties.'.Illuminate\Support\Str::slug($specialization->name)) !== 'app.specialties.'.Illuminate\Support\Str::slug($specialization->name) ? __('app.specialties.'.Illuminate\Support\Str::slug($specialization->name)) : $specialization->name }}</option>@endforeach</select>
                <input name="city" value="{{ $filters['city'] ?? '' }}" placeholder="{{ __('admin.labels.city') }}" aria-label="{{ __('admin.labels.city') }}">
                <input type="number" name="experience" min="0" max="60" value="{{ $filters['experience'] ?? '' }}" placeholder="{{ __('admin.labels.minimum_experience') }}" aria-label="{{ __('admin.labels.filter_minimum_experience') }}">
                <select name="verification" aria-label="{{ __('admin.labels.filter_verification') }}"><option value="">{{ __('admin.labels.all_verifications') }}</option>@foreach (['pending', 'approved', 'rejected', 'documents_requested'] as $status)<option value="{{ $status }}" @selected(($filters['verification'] ?? '') === $status)>{{ __('admin.statuses.'.$status) }}</option>@endforeach</select>
                <select name="status" aria-label="{{ __('admin.labels.filter_account') }}"><option value="">{{ __('admin.labels.all_accounts') }}</option>@foreach (['active', 'inactive', 'suspended'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('admin.statuses.'.$status) }}</option>@endforeach</select>
                <select name="sort" aria-label="{{ __('admin.labels.sort_lawyers') }}"><option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('admin.labels.newest_first') }}</option><option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>{{ __('admin.labels.oldest_first') }}</option></select>
            @elseif ($section === 'clients')
                <select name="status" aria-label="{{ __('admin.labels.filter_account') }}"><option value="">{{ __('admin.labels.all_accounts') }}</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('admin.statuses.active') }}</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('admin.statuses.inactive') }}</option></select>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="{{ __('admin.labels.registration_from') }}">
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="{{ __('admin.labels.registration_to') }}">
                <select name="sort" aria-label="{{ __('admin.labels.sort_clients') }}"><option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('admin.labels.newest_first') }}</option><option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>{{ __('admin.labels.oldest_first') }}</option></select>
            @elseif ($section === 'appointments')
                <select name="status" aria-label="{{ __('admin.labels.filter_appointment_status') }}"><option value="">{{ __('admin.labels.all_statuses') }}</option>@foreach (['pending', 'accepted', 'completed', 'declined', 'cancelled'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('admin.statuses.'.$status) }}</option>@endforeach</select>
                <input name="lawyer" value="{{ $filters['lawyer'] ?? '' }}" placeholder="{{ __('admin.labels.lawyer_name') }}" aria-label="{{ __('admin.labels.filter_lawyer') }}">
                <input name="client" value="{{ $filters['client'] ?? '' }}" placeholder="{{ __('admin.labels.client_name_email') }}" aria-label="{{ __('admin.labels.filter_client') }}">
                <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" aria-label="{{ __('admin.labels.appointment_date') }}">
            @else
                <select name="status" aria-label="{{ __('admin.labels.filter_verification') }}"><option value="">{{ __('admin.labels.pending_documents_requested') }}</option>@foreach (['pending', 'approved', 'rejected', 'documents_requested'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('admin.statuses.'.$status) }}</option>@endforeach</select>
            @endif
            <button type="submit" class="admin-button">{{ __('admin.labels.apply_filters') }}</button>
            <a class="admin-clear-link" href="{{ url()->current() }}">{{ __('admin.labels.clear') }}</a>
        </form>
    @endif

    @if ($section === 'lawyers')
        <details class="admin-create-panel">
            <summary><span>＋</span> {{ __('admin.labels.add_lawyer') }}</summary>
            <form method="POST" action="{{ route('admin.lawyers.store') }}" enctype="multipart/form-data" class="admin-form-grid">@csrf
                <label>{{ __('admin.labels.name') }}<input name="name" value="{{ old('name') }}" required maxlength="120"></label>
                <label>{{ __('admin.labels.email') }}<input type="email" name="email" value="{{ old('email') }}" required maxlength="255"></label>
                <label>{{ __('admin.labels.phone') }}<input name="phone" value="{{ old('phone') }}" maxlength="40"></label>
                <label>{{ __('admin.labels.city') }}<input name="city" value="{{ old('city') }}" required maxlength="100"></label>
                <label>{{ __('admin.labels.initial_password') }}<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
                <label>{{ __('admin.labels.confirm_password') }}<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
                <label>{{ __('admin.labels.professional_title') }}<input name="title" value="{{ old('title', 'Attorney at Law') }}" required maxlength="120"></label>
                <label>{{ __('admin.labels.specialization') }}<select name="specialization" required><option value="">{{ __('admin.labels.choose_one') }}</option>@foreach ($specializations as $specialization)<option value="{{ $specialization->name }}">{{ __('app.specialties.'.Illuminate\Support\Str::slug($specialization->name)) !== 'app.specialties.'.Illuminate\Support\Str::slug($specialization->name) ? __('app.specialties.'.Illuminate\Support\Str::slug($specialization->name)) : $specialization->name }}</option>@endforeach</select></label>
                <label>{{ __('admin.labels.years_experience') }}<input type="number" name="years_experience" min="0" max="60" value="{{ old('years_experience', 0) }}" required></label>
                <label>{{ __('admin.labels.languages_comma') }}<input name="languages" value="{{ old('languages', 'Albanian, English') }}" required maxlength="200"></label>
                <label>{{ __('admin.labels.consultation_fee') }}<input type="number" name="consultation_fee" min="0" max="1000000"></label>
                <label>{{ __('admin.labels.profile_picture') }}<input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp"></label>
                <label>{{ __('admin.labels.credential_document') }}<input type="file" name="credential" accept=".pdf,.jpg,.jpeg,.png"></label>
                <label>{{ __('admin.labels.verification') }}<select name="verification_status" required>@foreach (['pending', 'approved', 'rejected', 'documents_requested'] as $status)<option value="{{ $status }}">{{ __('admin.statuses.'.$status) }}</option>@endforeach</select></label>
                <label>{{ __('admin.labels.account_status') }}<select name="account_status" required>@foreach (['active', 'inactive', 'suspended'] as $status)<option value="{{ $status }}">{{ __('admin.statuses.'.$status) }}</option>@endforeach</select></label>
                <label class="admin-form-wide">{{ __('admin.labels.summary') }}<textarea name="summary" required maxlength="1000" rows="2"></textarea></label>
                <label class="admin-form-wide">{{ __('admin.labels.biography') }}<textarea name="biography" required maxlength="10000" rows="3"></textarea></label>
                <label class="admin-form-wide">{{ __('admin.labels.qualifications') }}<textarea name="qualifications" maxlength="5000" rows="2"></textarea></label>
                <label>{{ __('admin.labels.education') }}<input name="education" maxlength="255"></label>
                <label class="admin-checkbox-label"><input type="checkbox" name="is_featured" value="1"> {{ __('admin.labels.feature_homepage') }}</label>
                <div class="admin-form-wide"><button class="admin-button" type="submit">{{ __('admin.labels.create_lawyer_profile') }}</button></div>
            </form>
        </details>
    @elseif ($section === 'clients')
        <details class="admin-create-panel">
            <summary><span>＋</span> {{ __('admin.labels.create_client_account') }}</summary>
            <form method="POST" action="{{ route('admin.clients.store') }}" class="admin-form-grid">@csrf
                <label>{{ __('admin.labels.name') }}<input name="name" required maxlength="120"></label><label>{{ __('admin.labels.email') }}<input type="email" name="email" required maxlength="255"></label>
                <label>{{ __('admin.labels.phone') }}<input name="phone" maxlength="40"></label><label>{{ __('admin.labels.city') }}<input name="city" maxlength="100"></label>
                <label>{{ __('admin.labels.initial_password') }}<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
                <label>{{ __('admin.labels.confirm_password') }}<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
                <div class="admin-form-wide"><button class="admin-button" type="submit">{{ __('admin.labels.create_client') }}</button></div>
            </form>
        </details>
    @elseif ($section === 'specializations')
        <details class="admin-create-panel">
            <summary><span>＋</span> {{ __('admin.labels.add_specialization') }}</summary>
            <form method="POST" action="{{ route('admin.specializations.store') }}" class="admin-form-grid">@csrf
                <label>{{ __('admin.labels.name') }}<input name="name" required maxlength="100"></label><label>{{ __('admin.labels.description') }}<input name="description" maxlength="1000"></label>
                <button class="admin-button" type="submit">{{ __('admin.labels.create_specialization') }}</button>
            </form>
        </details>
    @elseif ($section === 'administrators' && auth()->user()->role === 'super_admin')
        <details class="admin-create-panel">
            <summary><span>＋</span> {{ __('admin.labels.create_administrator') }}</summary>
            <form method="POST" action="{{ route('admin.administrators.store') }}" class="admin-form-grid">@csrf
                <label>{{ __('admin.labels.name') }}<input name="name" required maxlength="120"></label><label>{{ __('admin.labels.email') }}<input name="email" type="email" required maxlength="255"></label>
                <label>{{ __('admin.labels.role') }}<select name="role"><option value="admin">{{ __('admin.statuses.admin') }}</option><option value="moderator">{{ __('admin.statuses.moderator') }}</option></select></label>
                <label>{{ __('admin.labels.initial_password') }}<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
                <label>{{ __('admin.labels.confirm_password') }}<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
                <fieldset class="admin-permission-fieldset"><legend>{{ __('admin.labels.admin_permissions') }}</legend>@foreach (['dashboard' => __('admin.layout.overview'), 'lawyers' => __('admin.layout.lawyers'), 'clients' => __('admin.layout.clients'), 'appointments' => __('admin.layout.appointments'), 'verifications' => __('admin.labels.verifications'), 'specializations' => __('admin.layout.specializations'), 'reports' => __('admin.labels.reports_audit')] as $key => $label)<label><input type="checkbox" name="admin_permissions[]" value="{{ $key }}"> {{ $label }}</label>@endforeach</fieldset>
                <div class="admin-form-wide"><button class="admin-button" type="submit">{{ __('admin.labels.create_staff_account') }}</button></div>
            </form>
        </details>
    @elseif ($section === 'notifications')
        <form method="POST" action="{{ route('admin.notifications.read-all') }}" class="admin-notification-actions">@csrf<button class="admin-button admin-button-outline" type="submit">{{ __('admin.labels.mark_all_read') }}</button></form>
    @elseif ($section === 'activity')
        <div class="admin-report-links">@foreach (['lawyers' => 'lawyer_report', 'clients' => 'client_report', 'registrations' => 'registration_report', 'appointments' => 'appointment_report', 'verifications' => 'verification_report', 'suspensions' => 'suspended_accounts_report'] as $type => $label)<a class="admin-button admin-button-outline" href="{{ route('admin.reports.export', $type) }}">{{ __('admin.labels.'.$label) }} · CSV</a>@endforeach</div>
    @endif

    <section class="admin-panel admin-table-panel">
        <div class="admin-panel-heading"><div><span>{{ __('admin.labels.platform_records') }}</span><h2>{{ $heading }}</h2></div></div>
        <div class="admin-table-scroll">
            <table class="admin-table">
                @if ($section === 'lawyers')
                    <thead><tr><th>{{ __('admin.labels.lawyer') }}</th><th>{{ __('admin.labels.contact_city') }}</th><th>{{ __('admin.labels.specialization') }}</th><th>{{ __('admin.labels.experience') }}</th><th>{{ __('admin.labels.appointments') }}</th><th>{{ __('admin.labels.verification') }}</th><th>{{ __('admin.labels.account') }}</th><th>{{ __('admin.labels.joined') }}</th><th>{{ __('admin.labels.manage') }}</th></tr></thead>
                    <tbody>@forelse ($records as $lawyer)
                        <tr>
                            <td><div class="admin-person">@if ($lawyer->photo_url)<img src="{{ $lawyer->photo_url }}" alt="" loading="lazy">@else<span class="admin-avatar">{{ mb_strtoupper(mb_substr($lawyer->name, 0, 1)) }}</span>@endif<div><strong>{{ $lawyer->name }}</strong><small>{{ $lawyer->title }}</small></div></div><details class="admin-row-details"><summary>{{ __('admin.labels.profile_recent_activity') }}</summary><p>{{ $lawyer->summary }}</p><p><strong>{{ __('admin.labels.qualifications') }}:</strong> {{ $lawyer->qualifications ?: __('admin.labels.not_provided') }}</p><p><strong>{{ __('admin.labels.education') }}:</strong> {{ $lawyer->education ?: __('admin.labels.not_provided') }}</p><p><strong>{{ __('admin.labels.last_profile_update') }}:</strong> {{ $lawyer->updated_at->locale(app()->getLocale())->translatedFormat('j M, Y') }}</p>@if ($lawyer->consultationRequests->isNotEmpty())<p><strong>{{ __('admin.labels.recent_appointments') }}:</strong></p>@foreach ($lawyer->consultationRequests as $request)<p>{{ $request->user?->name ?? __('admin.labels.account_removed') }} · {{ $request->appointment_at?->locale(app()->getLocale())->translatedFormat('j M, Y H:i') ?? __('admin.labels.unscheduled') }} · {{ __('admin.statuses.'.$request->status) }}</p>@endforeach @endif @if ($lawyer->documents->isNotEmpty())<p><strong>{{ __('admin.labels.credentials') }}:</strong> @foreach ($lawyer->documents as $document)<a href="{{ route('admin.lawyers.credential', [$lawyer, $document]) }}">{{ $document->original_name }}</a> · @endforeach</p>@endif</details></td>
                            <td>{{ $lawyer->email ?: $lawyer->user?->email }}<small>{{ $lawyer->phone ?: '—' }} · {{ $lawyer->city }}</small></td><td>{{ $lawyer->specialization }}</td>
                            <td>{{ $lawyer->years_experience }}</td><td>{{ $lawyer->consultation_requests_count }}</td><td><span class="admin-status status-{{ $lawyer->verification_status }}">{{ __('admin.statuses.'.$lawyer->verification_status) }}</span></td><td><span class="admin-status status-{{ $lawyer->account_status }}">{{ __('admin.statuses.'.$lawyer->account_status) }}</span>@if ($lawyer->is_featured)<small>{{ __('admin.labels.featured') }}</small>@endif</td><td>{{ $lawyer->created_at->locale(app()->getLocale())->translatedFormat('j M, Y') }}</td>
                            <td><details class="admin-row-details"><summary>{{ __('admin.labels.edit') }}</summary>
                                @if ($lawyer->user)
                                    <form method="POST" action="{{ route('admin.lawyers.update', $lawyer) }}" enctype="multipart/form-data" class="admin-inline-form">@csrf @method('PUT')
                                        <label>{{ __('admin.labels.name') }}<input name="name" value="{{ $lawyer->name }}" required maxlength="120"></label><label>{{ __('admin.labels.email') }}<input type="email" name="email" value="{{ $lawyer->user->email }}" required></label>
                                        <label>{{ __('admin.labels.phone') }}<input name="phone" value="{{ $lawyer->phone }}"></label><label>{{ __('admin.labels.city') }}<input name="city" value="{{ $lawyer->city }}" required></label>
                                        <label>{{ __('admin.labels.title') }}<input name="title" value="{{ $lawyer->title }}" required></label><label>{{ __('admin.labels.specialization') }}<select name="specialization">@foreach ($specializations as $specialization)<option value="{{ $specialization->name }}" @selected($lawyer->specialization === $specialization->name)>{{ __('app.specialties.'.Illuminate\Support\Str::slug($specialization->name)) !== 'app.specialties.'.Illuminate\Support\Str::slug($specialization->name) ? __('app.specialties.'.Illuminate\Support\Str::slug($specialization->name)) : $specialization->name }}</option>@endforeach</select></label>
                                        <label>{{ __('admin.labels.experience') }}<input type="number" name="years_experience" value="{{ $lawyer->years_experience }}" min="0" max="60" required></label><label>{{ __('admin.labels.languages') }}<input name="languages" value="{{ implode(', ', $lawyer->languages ?? []) }}" required></label>
                                        <label>{{ __('admin.labels.fee') }}<input type="number" name="consultation_fee" value="{{ $lawyer->consultation_fee }}" min="0"></label><label>{{ __('admin.labels.status') }}<select name="account_status">@foreach (['active', 'inactive', 'suspended'] as $status)<option value="{{ $status }}" @selected($lawyer->account_status === $status)>{{ __('admin.statuses.'.$status) }}</option>@endforeach</select></label>
                                        <label class="admin-inline-wide">{{ __('admin.labels.summary') }}<textarea name="summary" required>{{ $lawyer->summary }}</textarea></label><label class="admin-inline-wide">{{ __('admin.labels.biography') }}<textarea name="biography" required>{{ $lawyer->biography }}</textarea></label>
                                        <label class="admin-inline-wide">{{ __('admin.labels.qualifications') }}<textarea name="qualifications">{{ $lawyer->qualifications }}</textarea></label><label>{{ __('admin.labels.education') }}<input name="education" value="{{ $lawyer->education }}"></label>
                                        <label>{{ __('admin.labels.profile_picture') }}<input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp"></label><label>{{ __('admin.labels.credential_document') }}<input type="file" name="credential" accept=".pdf,.jpg,.jpeg,.png"></label>
                                        <label class="admin-checkbox-label"><input type="checkbox" name="is_featured" value="1" @checked($lawyer->is_featured)> {{ __('admin.labels.featured') }}</label><button class="admin-button" type="submit">{{ __('admin.labels.save_changes') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.lawyers.destroy', $lawyer) }}" onsubmit="return confirm(@js(__('admin.labels.deactivate_lawyer_confirm')))">@csrf @method('DELETE')<button class="admin-danger-link" type="submit">{{ __('admin.labels.deactivate_account') }}</button></form>
                                @else <p>{{ __('admin.labels.imported_profile_unlinked') }}</p>@endif
                            </details></td>
                        </tr>
                    @empty<tr><td colspan="9" class="admin-empty-cell">{{ __('admin.labels.no_lawyers_match') }}</td></tr>@endforelse</tbody>
                @elseif ($section === 'clients')
                    <thead><tr><th>{{ __('admin.labels.client') }}</th><th>{{ __('admin.labels.contact_city') }}</th><th>{{ __('admin.labels.city') }}</th><th>{{ __('admin.labels.appointments') }}</th><th>{{ __('admin.labels.account') }}</th><th>{{ __('admin.labels.registered') }}</th><th>{{ __('admin.labels.manage') }}</th></tr></thead>
                    <tbody>@forelse ($records as $client)<tr>
                        <td><div class="admin-person"><span class="admin-avatar">{{ mb_strtoupper(mb_substr($client->name, 0, 1)) }}</span><div><strong>{{ $client->name }}</strong><small>{{ __('admin.labels.client_number', ['id' => $client->id]) }}</small></div></div><details class="admin-row-details"><summary>{{ __('admin.labels.appointment_history') }}</summary>@forelse($client->consultationRequests as $request)<p>{{ $request->lawyer?->name ?? __('admin.labels.account_removed') }} · {{ $request->appointment_at?->locale(app()->getLocale())->translatedFormat('j M, Y H:i') ?? __('admin.labels.unscheduled') }} · {{ __('admin.statuses.'.$request->status) }}</p>@empty<p>{{ __('admin.labels.no_appointments') }}</p>@endforelse</details></td><td>{{ $client->email }}<small>{{ $client->phone ?: '—' }}</small></td><td>{{ $client->city ?: '—' }}</td><td>{{ $client->consultation_requests_count }}</td><td><span class="admin-status {{ $client->is_active ? 'status-active' : 'status-suspended' }}">{{ __('admin.statuses.'.($client->is_active ? 'active' : 'suspended')) }}</span></td><td>{{ $client->created_at->locale(app()->getLocale())->translatedFormat('j M, Y') }}</td>
                        <td><details class="admin-row-details"><summary>{{ __('admin.labels.edit') }}</summary><form method="POST" action="{{ route('admin.clients.update', $client) }}" class="admin-inline-form">@csrf @method('PUT')
                            <label>{{ __('admin.labels.name') }}<input name="name" value="{{ $client->name }}" required></label><label>{{ __('admin.labels.email') }}<input type="email" name="email" value="{{ $client->email }}" required></label><label>{{ __('admin.labels.phone') }}<input name="phone" value="{{ $client->phone }}"></label><label>{{ __('admin.labels.city') }}<input name="city" value="{{ $client->city }}"></label>
                            <label>{{ __('admin.labels.status') }}<select name="is_active"><option value="1" @selected($client->is_active)>{{ __('admin.statuses.active') }}</option><option value="0" @selected(! $client->is_active)>{{ __('admin.statuses.suspended') }}</option></select></label><button class="admin-button" type="submit">{{ __('admin.labels.save_changes') }}</button>
                        </form><form method="POST" action="{{ route('admin.clients.destroy', $client) }}" onsubmit="return confirm(@js(__('admin.labels.deactivate_client_confirm')))">@csrf @method('DELETE')<button class="admin-danger-link" type="submit">{{ __('admin.labels.deactivate_account') }}</button></form></details></td>
                    </tr>@empty<tr><td colspan="7" class="admin-empty-cell">{{ __('admin.labels.no_clients_match') }}</td></tr>@endforelse</tbody>
                @elseif ($section === 'appointments')
                    <thead><tr><th>{{ __('admin.labels.appointment') }}</th><th>{{ __('admin.labels.lawyer') }}</th><th>{{ __('admin.labels.client') }}</th><th>{{ __('admin.labels.preferred_datetime') }}</th><th>{{ __('admin.labels.status') }}</th><th>{{ __('admin.labels.requested') }}</th><th>{{ __('admin.labels.manage') }}</th></tr></thead>
                    <tbody>@forelse ($records as $appointment)<tr>
                        <td>#{{ $appointment->id }}<details class="admin-row-details"><summary>{{ __('admin.labels.request_details') }}</summary><p>{{ $appointment->message }}</p></details></td><td>{{ $appointment->lawyer?->name ?? __('admin.labels.account_removed') }}<small>{{ $appointment->lawyer?->specialization }}</small></td><td>{{ $appointment->user?->name ?? __('admin.labels.account_removed') }}<small>{{ $appointment->user?->email }}</small></td><td>{{ $appointment->appointment_at?->locale(app()->getLocale())->translatedFormat('j M, Y · H:i') ?? __('admin.labels.not_scheduled') }}</td><td><span class="admin-status status-{{ $appointment->status }}">{{ __('admin.statuses.'.$appointment->status) }}</span></td><td>{{ $appointment->created_at->locale(app()->getLocale())->translatedFormat('j M, Y') }}</td>
                        <td><details class="admin-row-details"><summary>{{ __('admin.labels.update') }}</summary><form method="POST" action="{{ route('admin.appointments.update', $appointment) }}" class="admin-inline-form">@csrf @method('PATCH')
                            <label>{{ __('admin.labels.appointment_time') }}<input type="datetime-local" name="appointment_at" value="{{ $appointment->appointment_at?->format('Y-m-d\TH:i') }}"></label><label>{{ __('admin.labels.status') }}<select name="status" required>@foreach (['pending', 'accepted', 'completed', 'declined', 'cancelled'] as $status)<option value="{{ $status }}" @selected($appointment->status === $status)>{{ __('admin.statuses.'.$status) }}</option>@endforeach</select></label><button class="admin-button" type="submit">{{ __('admin.labels.save_appointment') }}</button>
                        </form><form method="POST" action="{{ route('admin.appointments.destroy', $appointment) }}" onsubmit="return confirm(@js(__('admin.labels.archive_appointment_confirm')))">@csrf @method('DELETE')<button class="admin-danger-link" type="submit">{{ __('admin.labels.archive_appointment') }}</button></form></details></td>
                    </tr>@empty<tr><td colspan="7" class="admin-empty-cell">{{ __('admin.labels.no_appointments_match') }}</td></tr>@endforelse</tbody>
                @elseif ($section === 'verifications')
                    <thead><tr><th>{{ __('admin.labels.applicant') }}</th><th>{{ __('admin.labels.professional_profile') }}</th><th>{{ __('admin.labels.credentials') }}</th><th>{{ __('admin.labels.submitted') }}</th><th>{{ __('admin.labels.decision') }}</th></tr></thead>
                    <tbody>@forelse ($records as $lawyer)<tr>
                        <td><div class="admin-person"><span class="admin-avatar">{{ mb_strtoupper(mb_substr($lawyer->name, 0, 1)) }}</span><div><strong>{{ $lawyer->name }}</strong><small>{{ $lawyer->email }} · {{ $lawyer->city }}</small></div></div></td>
                        <td>{{ $lawyer->title }}<small>{{ $lawyer->specialization }} · {{ $lawyer->years_experience }}</small><details class="admin-row-details"><summary>{{ __('admin.labels.qualifications') }} & {{ __('admin.labels.summary') }}</summary><p>{{ $lawyer->qualifications ?: __('admin.labels.no_qualifications_submitted') }}</p><p>{{ $lawyer->education ?: __('admin.labels.no_education_submitted') }}</p><p>{{ $lawyer->summary }}</p></details></td>
                        <td>@forelse ($lawyer->documents as $document)<a class="admin-document-link" href="{{ route('admin.lawyers.credential', [$lawyer, $document]) }}">↓ {{ $document->original_name }}</a>@empty<span class="admin-muted">{{ __('admin.labels.no_documents') }}</span>@endforelse
                            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.lawyers.credentials.store', $lawyer) }}" class="admin-upload-form">@csrf<input type="file" name="credential" accept=".pdf,.jpg,.jpeg,.png" required><button type="submit">{{ __('admin.labels.upload_document') }}</button></form>
                        </td><td>{{ $lawyer->created_at->locale(app()->getLocale())->translatedFormat('j M, Y') }}</td>
                        <td><form method="POST" action="{{ route('admin.lawyers.verification', $lawyer) }}" class="admin-inline-form">@csrf @method('PATCH')
                            <label>{{ __('admin.labels.decision') }}<select name="verification_status" required>@foreach (['pending', 'approved', 'rejected', 'documents_requested'] as $status)<option value="{{ $status }}" @selected($lawyer->verification_status === $status)>{{ __('admin.statuses.'.$status) }}</option>@endforeach</select></label>
                            <label>{{ __('admin.labels.reason_follow_up') }}<textarea name="verification_notes" rows="3" maxlength="3000">{{ $lawyer->verification_notes }}</textarea></label><button class="admin-button" type="submit">{{ __('admin.labels.save_decision') }}</button>
                        </form></td>
                    </tr>@empty<tr><td colspan="5" class="admin-empty-cell">{{ __('admin.labels.no_applications_review') }}</td></tr>@endforelse</tbody>
                @elseif ($section === 'specializations')
                    <thead><tr><th>{{ __('admin.labels.specialization') }}</th><th>{{ __('admin.labels.lawyers_count') }}</th><th>{{ __('admin.labels.description') }}</th><th>{{ __('admin.labels.manage') }}</th></tr></thead>
                    <tbody>@forelse ($records as $specialization)<tr><td><strong>{{ __('app.specialties.'.Illuminate\Support\Str::slug($specialization->name)) !== 'app.specialties.'.Illuminate\Support\Str::slug($specialization->name) ? __('app.specialties.'.Illuminate\Support\Str::slug($specialization->name)) : $specialization->name }}</strong></td><td>{{ $specialization->lawyers_count }}</td><td>{{ $specialization->description ?: '—' }}</td>
                        <td><details class="admin-row-details"><summary>{{ __('admin.labels.edit') }}</summary><form method="POST" action="{{ route('admin.specializations.update', $specialization) }}" class="admin-inline-form">@csrf @method('PUT')
                            <label>{{ __('admin.labels.name') }}<input name="name" value="{{ $specialization->name }}" required maxlength="100"></label><label>{{ __('admin.labels.description') }}<textarea name="description" maxlength="1000">{{ $specialization->description }}</textarea></label><button class="admin-button" type="submit">{{ __('admin.labels.save_update_profiles') }}</button>
                        </form><form method="POST" action="{{ route('admin.specializations.destroy', $specialization) }}" onsubmit="return confirm(@js(__('admin.labels.delete_specialization_confirm')))">@csrf @method('DELETE')<button class="admin-danger-link" type="submit" @disabled($specialization->lawyers_count > 0)>{{ __('admin.labels.delete_unused_specialization') }}</button></form></details></td>
                    </tr>@empty<tr><td colspan="4" class="admin-empty-cell">{{ __('admin.labels.no_specializations_configured') }}</td></tr>@endforelse</tbody>
                @elseif ($section === 'administrators')
                    <thead><tr><th>{{ __('admin.labels.administrator') }}</th><th>{{ __('admin.labels.role') }}</th><th>{{ __('admin.labels.permissions') }}</th><th>{{ __('admin.labels.status') }}</th><th>{{ __('admin.labels.joined') }}</th><th>{{ __('admin.labels.manage') }}</th></tr></thead>
                    <tbody>@forelse ($records as $administrator)<tr><td><div class="admin-person"><span class="admin-avatar">{{ mb_strtoupper(mb_substr($administrator->name, 0, 1)) }}</span><div><strong>{{ $administrator->name }}</strong><small>{{ $administrator->email }}</small></div></div></td><td>{{ __('admin.statuses.'.$administrator->role) }}</td>
                        <td>{{ $administrator->role === 'super_admin' ? __('admin.labels.full_platform_access') : implode(', ', array_map(fn (string $permission) => __('admin.permissions.'.$permission), $administrator->role === 'moderator' ? ['verifications'] : ($administrator->admin_permissions ?? []))) }}</td><td><span class="admin-status {{ $administrator->is_active ? 'status-active' : 'status-suspended' }}">{{ __('admin.statuses.'.($administrator->is_active ? 'active' : 'inactive')) }}</span></td><td>{{ $administrator->created_at->locale(app()->getLocale())->translatedFormat('j M, Y') }}</td>
                        <td>@if (auth()->user()->role === 'super_admin' && $administrator->role !== 'super_admin')
                            <details class="admin-row-details"><summary>{{ __('admin.labels.edit_access') }}</summary><form method="POST" action="{{ route('admin.administrators.update', $administrator) }}" class="admin-inline-form">@csrf @method('PUT')
                                <label>{{ __('admin.labels.name') }}<input name="name" value="{{ $administrator->name }}" required></label><label>{{ __('admin.labels.email') }}<input type="email" name="email" value="{{ $administrator->email }}" required></label>
                                <label>{{ __('admin.labels.role') }}<select name="role"><option value="admin" @selected($administrator->role === 'admin')>{{ __('admin.statuses.admin') }}</option><option value="moderator" @selected($administrator->role === 'moderator')>{{ __('admin.statuses.moderator') }}</option></select></label><label>{{ __('admin.labels.status') }}<select name="is_active"><option value="1" @selected($administrator->is_active)>{{ __('admin.statuses.active') }}</option><option value="0" @selected(! $administrator->is_active)>{{ __('admin.statuses.inactive') }}</option></select></label>
                                <fieldset class="admin-permission-fieldset"><legend>{{ __('admin.labels.permissions') }}</legend>@foreach (['dashboard' => __('admin.layout.overview'), 'lawyers' => __('admin.layout.lawyers'), 'clients' => __('admin.layout.clients'), 'appointments' => __('admin.layout.appointments'), 'verifications' => __('admin.labels.verifications'), 'specializations' => __('admin.layout.specializations'), 'reports' => __('admin.labels.reports_audit')] as $key => $label)<label><input type="checkbox" name="admin_permissions[]" value="{{ $key }}" @checked(in_array($key, $administrator->admin_permissions ?? [], true))> {{ $label }}</label>@endforeach</fieldset>
                                <button class="admin-button" type="submit">{{ __('admin.labels.save_access') }}</button>
                            </form>
                            @if ($administrator->id !== auth()->id())<form method="POST" action="{{ route('admin.administrators.status', $administrator) }}">@csrf @method('PATCH')<button class="admin-danger-link" type="submit">{{ $administrator->is_active ? __('admin.labels.deactivate_administrator') : __('admin.labels.reactivate_administrator') }}</button></form>@endif
                            </details>
                        @elseif($administrator->id === auth()->id())<span class="admin-muted">{{ __('admin.labels.signed_in_account') }}</span>@else<span class="admin-muted">{{ __('admin.labels.protected_account') }}</span>@endif</td>
                    </tr>@empty<tr><td colspan="6" class="admin-empty-cell">{{ __('admin.labels.no_administrators') }}</td></tr>@endforelse</tbody>
                @elseif ($section === 'activity')
                    <thead><tr><th>{{ __('admin.labels.time') }}</th><th>{{ __('admin.labels.administrator') }}</th><th>{{ __('admin.labels.action') }}</th><th>{{ __('admin.labels.affected_record') }}</th><th>{{ __('admin.labels.previous_values') }}</th><th>{{ __('admin.labels.updated_values') }}</th></tr></thead>
                    <tbody>@forelse ($records as $log)<tr><td>{{ $log->created_at->locale(app()->getLocale())->translatedFormat('j M, Y H:i:s') }}</td><td>{{ $log->admin?->name ?? __('admin.labels.former_administrator') }}<small>{{ $log->ip_address }}</small></td><td>{{ __('admin.activity_actions.' . $log->action) !== 'admin.activity_actions.' . $log->action ? __('admin.activity_actions.' . $log->action) : str_replace('_', ' ', $log->action) }}</td><td>{{ class_basename($log->subject_type ?? 'Platform') }} #{{ $log->subject_id }}</td><td><code>{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</code></td><td><code>{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code></td></tr>@empty<tr><td colspan="6" class="admin-empty-cell">{{ __('admin.labels.admin_actions_empty') }}</td></tr>@endforelse</tbody>
                @else
                    <thead><tr><th>{{ __('admin.labels.alert') }}</th><th>{{ __('admin.labels.details') }}</th><th>{{ __('admin.labels.created') }}</th><th>{{ __('admin.labels.status') }}</th><th>{{ __('admin.labels.action') }}</th></tr></thead>
                    <tbody>@forelse ($records as $notification)<tr><td><span class="admin-status status-{{ $notification->type }}">{{ $notification->localized_type }}</span><strong class="admin-notification-title">{{ $notification->localized_title }}</strong></td><td>{{ $notification->localized_body }}</td><td>{{ $notification->created_at->locale(app()->getLocale())->translatedFormat('j M, Y H:i') }}</td><td><span class="admin-status {{ $notification->read_at ? 'status-inactive' : 'status-pending' }}">{{ $notification->read_at ? __('admin.labels.read') : __('admin.labels.unread') }}</span></td><td>@if(! $notification->read_at)<form method="POST" action="{{ route('admin.notifications.read', $notification) }}">@csrf @method('PATCH')<button class="admin-danger-link" type="submit">{{ __('admin.labels.mark_as_read') }}</button></form>@else<span class="admin-muted">—</span>@endif</td></tr>@empty<tr><td colspan="5" class="admin-empty-cell">{{ __('admin.labels.no_notifications') }}</td></tr>@endforelse</tbody>
                @endif
            </table>
        </div>
        <div class="admin-pagination">{{ $records->links() }}</div>
    </section>
@endsection

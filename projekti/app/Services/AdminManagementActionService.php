<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\AdminNotification;
use App\Models\ConsultationRequest;
use App\Models\Lawyer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminManagementActionService
{
    public function verifyLawyer(Request $request, Lawyer $lawyer, array $data): void
    {
        $this->authorize($request, 'verifications');
        $status = $data['verification_status'] ?? null;
        abort_unless(in_array($status, ['approved', 'rejected', 'documents_requested', 'pending'], true), 422);

        DB::transaction(function () use ($request, $lawyer, $status, $data): void {
            $old = [
                'verification_status' => $lawyer->verification_status,
                'verification_notes' => $lawyer->verification_notes,
                'verified_at' => $lawyer->verified_at?->toISOString(),
            ];
            $lawyer->update([
                ...$data,
                'verified_at' => $status === 'approved' ? ($lawyer->verified_at ?? now()) : null,
            ]);
            $this->audit($request, 'lawyer_verification_'.$status, $lawyer, $old, $data);
        });

        AdminNotification::notifyAdministrators(
            ['verifications'],
            'Lawyer verification updated',
            $lawyer->name.' verification status is now '.$lawyer->verification_status.'.',
            $lawyer,
        );
    }

    public function deleteLawyer(Request $request, Lawyer $lawyer): void
    {
        $this->authorize($request, 'lawyers');
        DB::transaction(function () use ($request, $lawyer): void {
            $lawyer->user?->delete();
            $lawyer->delete();
            $this->audit($request, 'lawyer_soft_deleted', $lawyer, ['deleted_at' => null], ['deleted_at' => now()->toISOString()]);
        });
    }

    public function deleteClient(Request $request, User $client): void
    {
        $this->authorize($request, 'clients');
        abort_unless($client->role === 'client', 404);
        DB::transaction(function () use ($request, $client): void {
            $client->delete();
            $this->audit($request, 'client_soft_deleted', $client, ['deleted_at' => null], ['deleted_at' => now()->toISOString()]);
        });
    }

    public function updateAppointment(Request $request, ConsultationRequest $appointment, array $data): void
    {
        $this->authorize($request, 'appointments');
        abort_unless(in_array($data['status'] ?? null, ['pending', 'accepted', 'completed', 'declined', 'cancelled'], true), 422);
        DB::transaction(function () use ($request, $appointment, $data): void {
            $old = $appointment->only(['appointment_at', 'status']);
            $appointment->update($data);
            $this->audit($request, 'appointment_updated', $appointment, $old, $data);
        });
        AdminNotification::notifyAdministrators(
            ['appointments'],
            'Appointment updated',
            'Appointment #'.$appointment->id.' status is now '.$appointment->status.'.',
            $appointment,
        );
    }

    public function deleteAppointment(Request $request, ConsultationRequest $appointment): void
    {
        $this->authorize($request, 'appointments');
        DB::transaction(function () use ($request, $appointment): void {
            $appointment->delete();
            $this->audit($request, 'appointment_soft_deleted', $appointment, ['deleted_at' => null], ['deleted_at' => now()->toISOString()]);
        });
    }

    private function authorize(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasAdminPermission($permission), 403);
    }

    private function audit(Request $request, string $action, object $subject, array $old, array $new): void
    {
        AdminAuditLog::create([
            'admin_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
        ]);
    }
}

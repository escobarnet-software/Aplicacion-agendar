<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Business;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use STS\FilamentImpersonate\Facades\Impersonation;

class AuditLogger
{
    public function log(string $action, ?Model $subject = null, array $meta = [], ?Business $business = null): AuditLog
    {
        $user = Auth::guard('web')->user();
        $impersonatorId = null;

        if ($user && Impersonation::isImpersonating()) {
            $impersonatorId = Impersonation::getImpersonatorId();
        }

        return AuditLog::create([
            'business_id' => $business?->id ?? ($subject instanceof Business ? $subject->id : $subject?->business_id ?? $user?->business_id),
            'user_id' => $user?->id,
            'impersonator_id' => $impersonatorId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'meta' => $meta ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}

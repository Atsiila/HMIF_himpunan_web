<?php

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('setting_url')) {
    function setting_url(string $key, string $fallback = ''): string
    {
        return Setting::url($key, $fallback);
    }
}

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $amount, bool $withCents = false): string
    {
        return 'Rp' . number_format((float) $amount, $withCents ? 2 : 0, ',', '.');
    }
}

if (! function_exists('audit')) {
    /**
     * Write one row into the audit trail. Kept deliberately cheap: it never throws
     * for an unauthenticated context and stores no payload beyond the subject pointer.
     */
    function audit(string $action, string $description, ?Model $subject = null): void
    {
        $user = Auth::user();

        ActivityLog::create([
            'user_id' => $user?->getKey(),
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 250),
        ]);
    }
}

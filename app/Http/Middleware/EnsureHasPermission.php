<?php

namespace App\Http\Middleware;

use App\Enums\SystemRole;
use App\Models\AccessLog;
use App\Models\User;
use App\Notifications\AdminSecurityActivity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission($permission)) {
            $log = AccessLog::record(
                resource: $request->path(),
                action: 'access_attempt',
                outcome: 'denied',
                user: $user,
            );

            $this->notifyAdministrators($user, $log->resource, 'denied');

            abort(403, 'You do not have permission to perform this action.');
        }

        $log = AccessLog::record(
            resource: $request->path(),
            action: 'view',
            outcome: 'allowed',
            user: $user,
        );

        $this->notifyAdministrators($user, $log->resource, 'allowed');

        return $next($request);
    }

    private function notifyAdministrators(?User $actor, string $resource, string $outcome): void
    {
        if ($actor?->hasRole(SystemRole::RegularUser)) {
            return;
        }

        User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', [
                SystemRole::SystemAdmin->value,
                SystemRole::Dpo->value,
            ]))
            ->each(fn (User $admin) => $admin->notify(new AdminSecurityActivity(
                actor: $actor?->name ?? 'Guest',
                resource: $resource,
                outcome: $outcome,
            )));
    }
}

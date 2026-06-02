<?php

namespace App\Http\Controllers;

use App\Services\PortalNotificationService;
use App\Models\User;

abstract class Controller
{
    protected function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = request()->user();

        return $user;
    }

    protected function ensureInternalUser(): void
    {
        abort_unless($this->currentUser()?->isInternal(), 403);
    }

    protected function ensureAdminUser(): void
    {
        abort_unless($this->currentUser()?->isAdmin(), 403);
    }

    protected function ensureClientAccess(?int $clientId): void
    {
        $user = $this->currentUser();

        abort_unless($user, 403);

        if ($user->isClient()) {
            abort_unless(
                $user->client_id !== null && (int) $user->client_id === (int) $clientId,
                403,
            );
        }
    }

    protected function visibleClientId(): ?int
    {
        $user = $this->currentUser();

        if (! $user || ! $user->isClient()) {
            return null;
        }

        abort_if($user->client_id === null, 403);

        return (int) $user->client_id;
    }

    protected function isClientPortalUser(): bool
    {
        return (bool) $this->currentUser()?->isClient();
    }

    protected function portalNotifications(): PortalNotificationService
    {
        return app(PortalNotificationService::class);
    }
}

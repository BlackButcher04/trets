<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Middleware;
use App\Core\Request;

/**
 * Route entry: [RoleMiddleware::class, 'ADMIN'].
 */
final class RoleMiddleware implements Middleware
{
    public function __construct(private readonly string $role)
    {
    }

    public function handle(Request $request): void
    {
        if (Auth::role() !== $this->role) {
            throw new HttpException(403, 'You do not have access to this page.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Modules\Auth\AuthService;
use App\Modules\Authorization\AuthorizationService;

final class RoleMiddleware
{
    private array $allowedRoles;

    public function __construct(string|array $roles)
    {
        $this->allowedRoles = is_array($roles) ? $roles : explode('|', $roles);
    }

    public function handle(Request $request, array $params = []): ?Response
    {
        $user = AuthService::user();
        if (!$user) {
            if ($request->isAjax()) {
                return Response::json(['error' => Translator::get('errors.forbidden')], 403);
            }
            return Response::redirect('/login');
        }

        $role = $user['role'] ?? null;
        $baseRole = $user['base_role'] ?? null;

        // 1. Direct role match
        if (in_array($role, $this->allowedRoles, true)) {
            return null;
        }

        // 2. Base role inheritance (for custom dynamic roles)
        if ($baseRole && in_array($baseRole, $this->allowedRoles, true)) {
            return null;
        }

        // 3. Super admin is always allowed
        if ($role === 'super_admin' || $baseRole === 'super_admin') {
            return null;
        }

        if ($request->isAjax()) {
            return Response::json(['error' => Translator::get('errors.forbidden')], 403);
        }
        return Response::html(View::render('errors/403', ['title' => '403'], 'public'), 403);
    }
}

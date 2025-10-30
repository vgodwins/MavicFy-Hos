<?php

namespace App;

use App\Http\Request;
use App\Http\Response;

class Security
{
    /**
     * Simple prototype authorization by role header.
     * Expects header: X-Role with role name.
     */
    public static function requireRole(Request $request, array $allowedRoles): void
    {
        $roleHeader = $request->headers['x-role'] ?? '';
        if (!$roleHeader || !in_array($roleHeader, $allowedRoles, true)) {
            Response::error('Forbidden', 403, ['required' => $allowedRoles]);
            exit;
        }
    }
}


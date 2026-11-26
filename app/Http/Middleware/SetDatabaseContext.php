<?php

namespace App\Http\Middleware;

use App\Support\DatabaseContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Memberi tahu PostgreSQL siapa yang sedang memakai aplikasi, untuk kebijakan Row-Level Security. */
class SetDatabaseContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        DatabaseContext::apply($user?->id, match (true) {
            $user === null => DatabaseContext::ANONYMOUS,
            $user->isAdmin() => DatabaseContext::ADMIN,
            default => DatabaseContext::USER,
        });

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UpdateUserLastSeen
{
    /** تحديث آخر ظهور على الأكثر مرة كل 60 ثانية لتقليل الكتابة على قاعدة البيانات */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isBanned()) {
            $last = $user->last_seen_at;
            if ($last === null || $last->diffInSeconds(now()) >= 60) {
                User::query()->whereKey($user->id)->update(['last_seen_at' => now()]);
                $user->last_seen_at = now();
            }
        }

        return $next($request);
    }
}

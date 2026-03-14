<?php

declare(strict_types=1);

namespace App\Application\Users;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ListChatUsers
{
    public function execute(Authenticatable $authUser): Collection
    {
        $authId = $authUser->getAuthIdentifier();

        return User::query()
            ->whereKeyNot($authId)
            ->leftJoin('messages', function ($join) use ($authId) {
                $join->on('messages.sender_id', '=', 'users.id')
                    ->where('messages.recipient_id', '=', $authId)
                    ->whereNull('messages.read_at');
            })
            ->groupBy('users.id', 'users.name', 'users.email', 'users.avatar_path')
            ->orderBy('users.name')
            ->get([
                'users.id',
                'users.name',
                'users.email',
                'users.avatar_path',
                DB::raw('COUNT(messages.id) as unread_count'),
            ]);
    }
}

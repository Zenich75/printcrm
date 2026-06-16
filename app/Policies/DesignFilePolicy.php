<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DesignFile;
use App\Models\OrderItem;
use App\Models\User;

class DesignFilePolicy
{
    public function upload(User $user, OrderItem $item): bool
    {
        if (in_array($user->role, ['admin', 'manager'], true)) {
            return true;
        }

        if ($user->role === 'designer') {
            return $item->customItemDetail?->designer_id === $user->id;
        }

        return false;
    }

    public function download(User $user, DesignFile $file): bool
    {
        if (in_array($user->role, ['admin', 'manager'], true)) {
            return true;
        }

        if ($user->role === 'designer') {
            return $file->orderItem->customItemDetail?->designer_id === $user->id;
        }

        return false;
    }

    public function delete(User $user, DesignFile $file): bool
    {
        return $user->role === 'admin' || $file->uploaded_by === $user->id;
    }
}

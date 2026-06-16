<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'manager'], true);
    }

    public function view(User $user, Order $order): bool
    {
        if (in_array($user->role, ['admin', 'manager'], true)) {
            return true;
        }

        if ($user->role === 'designer') {
            return $order->items()->whereHas('customItemDetail', function ($q) use ($user) {
                $q->where('designer_id', $user->id);
            })->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'manager'], true);
    }

    public function update(User $user, Order $order): bool
    {
        return in_array($user->role, ['admin', 'manager'], true);
    }

    public function delete(User $user, Order $order): bool
    {
        return in_array($user->role, ['admin', 'manager'], true)
            && $order->status === 'draft';
    }

    public function overridePrice(User $user, Order $order): bool
    {
        return in_array($user->role, ['admin', 'manager'], true);
    }

    public function viewLogs(User $user, Order $order): bool
    {
        return $user->role === 'admin';
    }

    public function advanceStatus(User $user, Order $order, string $targetStatus): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'manager' && $targetStatus !== 'draft') {
            return true;
        }

        if ($user->role === 'designer') {
            return $order->status === 'inwork'
                && $targetStatus === 'toprint'
                && $order->items()->whereHas('customItemDetail', function ($q) use ($user) {
                    $q->where('designer_id', $user->id);
                })->exists();
        }

        return false;
    }
}

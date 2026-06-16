<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;

class OrderItemPolicy
{
    public function view(User $user, OrderItem $item): bool
    {
        return app(OrderPolicy::class)->view($user, $item->order);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'manager'], true);
    }

    public function update(User $user, OrderItem $item): bool
    {
        return in_array($user->role, ['admin', 'manager'], true)
            && ! $item->is_archived_snapshot;
    }

    public function delete(User $user, OrderItem $item): bool
    {
        return in_array($user->role, ['admin', 'manager'], true)
            && ! $item->is_archived_snapshot;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientsController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Order::class);

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:50'],
            'email'   => ['nullable', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
        ]);

        $client = Client::create($data);

        return response()->json(
            $client->only('id', 'name', 'phone', 'email', 'company'),
            201
        );
    }
}

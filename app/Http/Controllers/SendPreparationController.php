<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class SendPreparationController extends Controller
{
    public function index(): View
    {
        return view('livewire.send-preparation.send-preparation-list');
    }
}

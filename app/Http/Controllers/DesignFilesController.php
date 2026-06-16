<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreDesignFileRequest;
use App\Models\DesignFile;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DesignFilesController extends Controller
{
    public function store(StoreDesignFileRequest $request): RedirectResponse
    {
        $item = OrderItem::findOrFail($request->order_item_id);
        $file = $request->file('file');

        $path = $file->storeAs(
            "{$item->order_id}/{$item->id}",
            Str::uuid() . '.' . $file->getClientOriginalExtension(),
            'designs'
        );

        DesignFile::create([
            'order_item_id' => $item->id,
            'uploaded_by'   => Auth::id(),
            'original_name' => $file->getClientOriginalName(),
            'path'          => $path,
            'size_bytes'    => $file->getSize(),
        ]);

        return back()->with('success', 'File uploaded.');
    }

    public function download(DesignFile $file): StreamedResponse
    {
        $this->authorize('download', $file);
        abort_unless(Storage::disk('designs')->exists($file->path), 404);

        return Storage::disk('designs')->download($file->path, $file->original_name);
    }

    public function destroy(DesignFile $file): RedirectResponse
    {
        $this->authorize('delete', $file);
        Storage::disk('designs')->delete($file->path);
        $file->delete();

        return back()->with('success', 'File deleted.');
    }
}

<?php

declare(strict_types=1);

namespace App\Livewire\Orders\Items;

use App\Models\DesignFile;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class FileUploader extends Component
{
    use WithFileUploads;

    public OrderItem $item;

    public mixed $uploadedFile = null;

    public bool $canUpload = false;

    public bool $canDelete = false;

    public function mount(OrderItem $item): void
    {
        $this->item      = $item;
        $this->canUpload = Gate::allows('upload', [DesignFile::class, $item]);
        $this->canDelete = Gate::allows('delete', new DesignFile(['uploaded_by' => Auth::id()]));
    }

    public function uploadFile(): void
    {
        $this->authorize('upload', [DesignFile::class, $this->item]);
        $this->validate(['uploadedFile' => 'required|file|max:102400|mimes:pdf,ai,psd,png,jpg,jpeg,tiff,tif,zip']);

        $uuid = Str::uuid();
        $ext  = $this->uploadedFile->getClientOriginalExtension();
        $path = $this->uploadedFile->storeAs(
            "{$this->item->order_id}/{$this->item->id}",
            "{$uuid}.{$ext}",
            'designs'
        );

        DesignFile::create([
            'order_item_id' => $this->item->id,
            'uploaded_by'   => Auth::id(),
            'original_name' => $this->uploadedFile->getClientOriginalName(),
            'path'          => $path,
            'size_bytes'    => $this->uploadedFile->getSize(),
        ]);

        $this->uploadedFile = null;
        $this->dispatch('file-uploaded');
    }

    public function deleteFile(int $id): void
    {
        $file = DesignFile::findOrFail($id);
        $this->authorize('delete', $file);
        Storage::disk('designs')->delete($file->path);
        $file->delete();
        $this->dispatch('file-deleted');
    }

    public function render(): View
    {
        $files = $this->item->designFiles()->with('uploader')->get();

        return view('livewire.orders.items.file-uploader', ['files' => $files]);
    }
}

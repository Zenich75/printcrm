<div class="space-y-4">
    @if ($canUpload)
        {{-- Drop zone --}}
        <div
            x-data="{
                dragging: false,
                limitMsg: '{{ addslashes(__('File exceeds 100 MB limit.')) }}',
                validate(file) {
                    const maxSize = 100 * 1024 * 1024;
                    const allowed = ['application/pdf', 'application/postscript', 'image/vnd.adobe.photoshop',
                                     'image/png', 'image/jpeg', 'image/tiff', 'application/zip',
                                     'application/x-zip-compressed'];
                    if (file.size > maxSize) { alert(this.limitMsg); return false; }
                    return true;
                },
                handleDrop(e) {
                    this.dragging = false;
                    const file = e.dataTransfer.files[0];
                    if (file && this.validate(file)) {
                        const input = $el.querySelector('input[type=file]');
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        input.files = dt.files;
                        input.dispatchEvent(new Event('change'));
                    }
                }
            }"
            x-on:dragover.prevent="dragging = true"
            x-on:dragleave.prevent="dragging = false"
            x-on:drop.prevent="handleDrop($event)"
            :class="dragging ? 'border-blue-400 bg-blue-50 dark:bg-blue-950' : 'border-zinc-300 dark:border-zinc-600'"
            class="relative flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed p-8 text-center transition-colors"
        >
            <flux:icon name="arrow-up-tray" class="size-8 text-zinc-400" />
            <flux:text class="text-sm text-zinc-500">{{ __('Drag & drop or browse') }}</flux:text>
            <flux:text class="text-xs text-zinc-400">{{ __('PDF, AI, PSD, PNG, JPG, TIFF, ZIP — max 100 MB') }}</flux:text>

            <input
                type="file"
                wire:model="uploadedFile"
                class="hidden"
                accept=".pdf,.ai,.psd,.png,.jpg,.jpeg,.tiff,.tif,.zip"
            >

            {{-- Upload progress --}}
            <div
                wire:loading
                wire:target="uploadedFile"
                class="mt-2 text-sm text-blue-600"
            >
                {{ __('Uploading...') }}
            </div>
        </div>

        @error('uploadedFile')
            <flux:text class="text-sm text-red-600">{{ $message }}</flux:text>
        @enderror

        @if ($uploadedFile)
            <div class="flex items-center justify-between rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800">
                <flux:text class="text-sm truncate max-w-xs">{{ $uploadedFile->getClientOriginalName() }}</flux:text>
                <flux:button wire:click="uploadFile" wire:loading.attr="disabled" variant="primary" size="sm">
                    <span wire:loading.remove wire:target="uploadFile">{{ __('Save file') }}</span>
                    <span wire:loading wire:target="uploadFile">{{ __('Saving...') }}</span>
                </flux:button>
            </div>
        @endif
    @endif

    {{-- File list --}}
    @if ($files->isNotEmpty())
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('File') }}</flux:table.column>
                <flux:table.column>{{ __('Size') }}</flux:table.column>
                <flux:table.column>{{ __('Uploaded by') }}</flux:table.column>
                <flux:table.column>{{ __('Date') }}</flux:table.column>
                @if ($canDelete)
                    <flux:table.column></flux:table.column>
                @endif
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($files as $file)
                    @php
                        $bytes = $file->size_bytes;
                        $formattedSize = match(true) {
                            $bytes >= 1_048_576 => round($bytes / 1_048_576, 1) . ' MB',
                            $bytes >= 1_024     => round($bytes / 1_024, 0) . ' KB',
                            default             => $bytes . ' B',
                        };
                        $ext = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));
                    @endphp
                    <flux:table.row wire:key="{{ $file->id }}">
                        <flux:table.cell>
                            <a
                                href="{{ route('design-files.download', $file) }}"
                                class="flex items-center gap-2 text-blue-600 hover:underline"
                            >
                                <flux:icon name="{{ in_array($ext, ['png', 'jpg', 'jpeg', 'tiff', 'tif']) ? 'photo' : 'document' }}" class="size-4 shrink-0" />
                                <span class="truncate max-w-xs">{{ $file->original_name }}</span>
                            </a>
                        </flux:table.cell>
                        <flux:table.cell>{{ $formattedSize }}</flux:table.cell>
                        <flux:table.cell>{{ $file->uploader?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $file->created_at->format('d.m.Y H:i') }}</flux:table.cell>
                        @if ($canDelete)
                            <flux:table.cell>
                                <flux:button
                                    x-data
                                    x-on:click="if (confirm('{{ addslashes(__('Delete :name?', ['name' => $file->original_name])) }}')) $wire.deleteFile({{ $file->id }})"
                                    variant="danger"
                                    size="sm"
                                    icon="trash"
                                >
                                </flux:button>
                            </flux:table.cell>
                        @endif
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @else
        <flux:text class="text-sm text-zinc-400">{{ __('No design files uploaded yet.') }}</flux:text>
    @endif
</div>

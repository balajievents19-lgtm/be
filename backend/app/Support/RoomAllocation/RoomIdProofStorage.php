<?php

namespace App\Support\RoomAllocation;

use App\Models\RoomEventGuest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RoomIdProofStorage
{
    public function store(RoomEventGuest $guest, UploadedFile $file): string
    {
        $this->assertSafe($file);

        if (filled($guest->id_proof_path)) {
            Storage::disk($this->disk())->delete($guest->id_proof_path);
        }

        $path = $file->store($this->directory().'/'.$guest->event_id, $this->disk());
        if (! is_string($path) || $path === '') {
            throw new RoomAllocationException('The ID proof file could not be stored.');
        }

        $guest->id_proof_path = $path;
        $guest->save();

        return $path;
    }

    public function download(RoomEventGuest $guest): StreamedResponse
    {
        $path = (string) $guest->id_proof_path;
        if ($path === '' || ! Storage::disk($this->disk())->exists($path)) {
            throw new RoomAllocationException('No ID proof file is stored for this guest.');
        }

        return Storage::disk($this->disk())->download($path);
    }

    private function assertSafe(UploadedFile $file): void
    {
        $maxKb = (int) config('room_allocation.id_proof_max_kb', 4096);
        if ($file->getSize() > $maxKb * 1024) {
            throw new RoomAllocationException('The ID proof file is larger than the allowed size.');
        }

        $mime = (string) $file->getMimeType();
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (! in_array($mime, $allowed, true)) {
            throw new RoomAllocationException('ID proof files must be a JPEG, PNG, WebP or PDF.');
        }
    }

    private function disk(): string
    {
        return (string) config('room_allocation.id_proof_disk', 'local');
    }

    private function directory(): string
    {
        return (string) config('room_allocation.id_proof_directory', 'room-allocation/id-proofs');
    }
}

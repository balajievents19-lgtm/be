<?php

namespace App\Support\RoomAllocation;

use App\Enums\RoomReceiptStatus;
use App\Models\RoomAllocation;
use App\Models\RoomAllocationReceipt;
use App\Models\Setting;
use App\Support\Brand;
use App\Support\Media\ProtectedMedia;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

final class RoomAllocationPdf
{
    public function html(RoomAllocation $allocation, RoomAllocationReceipt $receipt): string
    {
        $allocation->loadMissing(['rooms.hotel', 'rooms.room', 'guest.event']);

        return view('room-allocation.receipt-pdf', $this->viewData($allocation, $receipt))->render();
    }

    public function output(RoomAllocation $allocation, RoomAllocationReceipt $receipt): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($allocation, $receipt));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(RoomAllocation $allocation, RoomAllocationReceipt $receipt): array
    {
        $settings = Setting::query()->first();
        $guest = $allocation->guest;
        $event = $allocation->event ?? $guest?->event;

        return [
            'allocation' => $allocation,
            'receipt' => $receipt,
            'guest' => $guest,
            'event' => $event,
            'company_name' => Brand::name($settings?->company_name),
            'tagline' => Brand::rewrite($settings?->company_tagline),
            'phone' => $settings?->phone,
            'email' => $settings?->email,
            'address' => Brand::rewrite($settings?->address),
            'logo_data_uri' => $this->logoDataUri($settings?->logo ?: $settings?->footer_logo),
            'is_outdated' => $receipt->status === RoomReceiptStatus::Superseded,
        ];
    }

    private function logoDataUri(?string $path): ?string
    {
        $relative = ProtectedMedia::normalizeRelative((string) $path);
        if ($relative === null) {
            return null;
        }

        foreach (['public', 'local'] as $disk) {
            try {
                if (Storage::disk($disk)->exists($relative)) {
                    $bytes = Storage::disk($disk)->get($relative);
                    $mime = Storage::disk($disk)->mimeType($relative) ?: 'image/png';

                    return 'data:'.$mime.';base64,'.base64_encode($bytes);
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }
}

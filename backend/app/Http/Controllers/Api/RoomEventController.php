<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Models\RoomAllocation;
use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use App\Models\RoomHotel;
use App\Models\RoomHotelRoom;
use App\Support\RoomAllocation\RoomAllocationException;
use App\Support\RoomAllocation\RoomAllocationService;
use App\Support\RoomAllocation\RoomAutoAllocationService;
use App\Support\RoomAllocation\RoomAllocationReportService;
use App\Support\RoomAllocation\RoomGuestExportService;
use App\Support\RoomAllocation\RoomGuestImportService;
use App\Support\RoomAllocation\RoomIdProofStorage;
use App\Support\RoomAllocation\RoomOccupancyService;
use App\Support\RoomAllocation\RoomStayService;
use App\Support\RoomAllocation\RoomWhatsAppFallback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoomEventController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->can('viewAny', RoomEvent::class), 403);

        $events = RoomEvent::query()
            ->visibleTo($user)
            ->withCount(['guests', 'allocations'])
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $events]);
    }

    public function show(Request $request, RoomEvent $roomEvent): JsonResponse
    {
        $this->authorize('view', $roomEvent);

        $roomEvent->load(['hotelAssignments.hotel', 'guests', 'allocations.rooms.room']);

        return response()->json(['data' => $roomEvent]);
    }

    public function guests(Request $request, RoomEvent $roomEvent): JsonResponse
    {
        $this->authorize('view', $roomEvent);

        $search = trim((string) $request->query('q', ''));
        $guests = $roomEvent->guests()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('mobile', 'like', '%'.$search.'%')
                        ->orWhere('family_group_name', 'like', '%'.$search.'%')
                        ->orWhere('guest_reference_id', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('allocation_status'), fn ($query) => $query->where('allocation_status', $request->query('allocation_status')))
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $guests]);
    }

    public function updateGuest(Request $request, RoomEventGuest $roomEventGuest): JsonResponse
    {
        $this->authorize('update', $roomEventGuest);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'family_group_name' => ['nullable', 'string', 'max:255'],
            'guest_reference_id' => ['nullable', 'string', 'max:80'],
            'guest_type' => ['nullable', 'string'],
            'male_count' => ['nullable', 'integer', 'min:0'],
            'female_count' => ['nullable', 'integer', 'min:0'],
            'total_persons' => ['nullable', 'integer', 'min:1'],
            'sharing_preference' => ['nullable', 'string'],
            'arrival_date' => ['nullable', 'date'],
            'departure_date' => ['nullable', 'date'],
            'id_proof_type' => ['nullable', 'string', 'max:50'],
            'id_proof_last4' => ['nullable', 'string', 'max:8'],
            'id_checked' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $roomEventGuest->fill($data);
        $roomEventGuest->updated_by = $request->user()?->id;
        $roomEventGuest->save();

        return response()->json(['data' => $roomEventGuest->fresh()]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', RoomEvent::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'arrival_date' => ['nullable', 'date'],
            'departure_date' => ['nullable', 'date', 'after_or_equal:arrival_date'],
            'status' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $event = RoomEvent::query()->create([
            ...$data,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json(['data' => $event], 201);
    }

    public function storeGuest(Request $request, RoomEvent $roomEvent): JsonResponse
    {
        $this->authorize('update', $roomEvent);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'family_group_name' => ['nullable', 'string', 'max:255'],
            'guest_reference_id' => ['nullable', 'string', 'max:80'],
            'guest_type' => ['nullable', 'string'],
            'male_count' => ['nullable', 'integer', 'min:0'],
            'female_count' => ['nullable', 'integer', 'min:0'],
            'total_persons' => ['nullable', 'integer', 'min:1'],
            'sharing_preference' => ['nullable', 'string'],
            'arrival_date' => ['nullable', 'date'],
            'departure_date' => ['nullable', 'date'],
            'id_proof_type' => ['nullable', 'string', 'max:50'],
            'id_proof_last4' => ['nullable', 'string', 'max:8'],
            'notes' => ['nullable', 'string'],
        ]);

        $guest = $roomEvent->guests()->create([
            ...$data,
            'total_persons' => $data['total_persons'] ?? max(1, (int) ($data['male_count'] ?? 0) + (int) ($data['female_count'] ?? 0)),
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json(['data' => $guest], 201);
    }

    public function importGuests(Request $request, RoomEvent $roomEvent, RoomGuestImportService $import): JsonResponse
    {
        $this->authorize('update', $roomEvent);
        $request->validate(['file' => ['required', 'file', 'max:2048']]);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        try {
            $result = $import->import($roomEvent, $file, $request->user());
        } catch (RoomAllocationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $result]);
    }

    public function exportGuests(RoomEvent $roomEvent, RoomGuestExportService $export): StreamedResponse
    {
        $this->authorize('export', $roomEvent);

        return $export->csv($roomEvent);
    }

    public function allocate(Request $request, RoomEventGuest $roomEventGuest, RoomAllocationService $allocations): JsonResponse
    {
        $this->authorize('update', $roomEventGuest);
        $guest = $roomEventGuest;

        $payload = $request->validate([
            'stay_from' => ['nullable', 'date'],
            'stay_to' => ['nullable', 'date'],
            'sharing_confirmed' => ['nullable', 'boolean'],
            'manager_approved' => ['nullable', 'boolean'],
            'approval_reason' => ['nullable', 'string'],
            'change_reason' => ['nullable', 'string'],
            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*.room_id' => ['required', 'integer'],
            'rooms.*.persons' => ['required', 'integer', 'min:1'],
            'rooms.*.male_count' => ['nullable', 'integer', 'min:0'],
            'rooms.*.female_count' => ['nullable', 'integer', 'min:0'],
            'rooms.*.extra_beds' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $allocation = $allocations->allocate($guest, $payload, $request->user());
        } catch (RoomAllocationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $allocation->load('rooms.room')]);
    }

    public function autoAllocate(Request $request, RoomEvent $roomEvent, RoomAutoAllocationService $auto): JsonResponse
    {
        $this->authorize('allocate', $roomEvent);

        try {
            $result = $auto->allocateEvent($roomEvent, $request->user());
        } catch (RoomAllocationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $result]);
    }

    public function checkIn(Request $request, RoomEventGuest $roomEventGuest, RoomStayService $stays): JsonResponse
    {
        $this->authorize('update', $roomEventGuest);

        try {
            $guest = $stays->checkIn($roomEventGuest, $request->user());
        } catch (RoomAllocationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $guest]);
    }

    public function checkOut(Request $request, RoomEventGuest $roomEventGuest, RoomStayService $stays): JsonResponse
    {
        $this->authorize('update', $roomEventGuest);

        try {
            $guest = $stays->checkOut($roomEventGuest, $request->user());
        } catch (RoomAllocationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $guest]);
    }

    public function whatsapp(Request $request, RoomAllocation $roomAllocation, RoomWhatsAppFallback $whatsapp): JsonResponse
    {
        $this->authorize('view', $roomAllocation);

        return response()->json([
            'data' => [
                'url' => $whatsapp->allocationUrl($roomAllocation),
                'sent' => false,
                'status' => 'manual_fallback',
            ],
        ]);
    }

    public function whatsappIdReminder(RoomEventGuest $roomEventGuest, RoomWhatsAppFallback $whatsapp): JsonResponse
    {
        $this->authorize('view', $roomEventGuest);

        return response()->json([
            'data' => [
                'url' => $whatsapp->missingIdReminderUrl($roomEventGuest),
                'sent' => false,
                'status' => 'manual_fallback',
            ],
        ]);
    }

    public function whatsappCheckIn(RoomEventGuest $roomEventGuest, RoomWhatsAppFallback $whatsapp): JsonResponse
    {
        $this->authorize('view', $roomEventGuest);

        return response()->json([
            'data' => [
                'url' => $whatsapp->checkInUrl($roomEventGuest),
                'sent' => false,
                'status' => 'manual_fallback',
            ],
        ]);
    }

    public function hotels(Request $request, RoomOccupancyService $occupancy): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->can('viewAny', RoomHotel::class), 403);

        $hotels = RoomHotel::query()
            ->withCount('rooms')
            ->orderBy('name')
            ->get()
            ->filter(fn (RoomHotel $hotel) => $user->can('view', $hotel))
            ->values()
            ->map(function (RoomHotel $hotel) use ($occupancy) {
                $rooms = $hotel->rooms()->where('is_active', true)->get();
                $capacity = $rooms->sum(fn (RoomHotelRoom $room) => $room->totalCapacity());
                $occupied = $rooms->sum(fn (RoomHotelRoom $room) => $occupancy->occupiedPersons($room->id, null, null));

                return [
                    ...$hotel->toArray(),
                    'capacity' => $capacity,
                    'occupied' => $occupied,
                    'available' => max(0, $capacity - $occupied),
                ];
            });

        return response()->json(['data' => $hotels]);
    }

    public function rooms(Request $request, RoomHotel $roomHotel, RoomOccupancyService $occupancy): JsonResponse
    {
        $this->authorize('view', $roomHotel);

        $rooms = $roomHotel->rooms()->orderBy('room_number')->get()->map(function (RoomHotelRoom $room) use ($occupancy) {
            $occupied = $occupancy->occupiedPersons($room->id, null, null);

            return [
                ...$room->toArray(),
                'capacity' => $room->totalCapacity(),
                'occupied' => $occupied,
                'available' => max(0, $room->totalCapacity() - $occupied),
            ];
        });

        return response()->json(['data' => $rooms]);
    }

    public function exportAllocations(RoomEvent $roomEvent, RoomAllocationReportService $reports): StreamedResponse
    {
        $this->authorize('export', $roomEvent);

        return $reports->allocationsCsv($roomEvent);
    }

    public function storeHotel(Request $request): JsonResponse
    {
        $this->authorize('create', RoomHotel::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => RoomHotel::query()->create($data)], 201);
    }

    public function storeRoom(Request $request, RoomHotel $roomHotel): JsonResponse
    {
        $this->authorize('update', $roomHotel);
        $hotel = $roomHotel;
        $data = $request->validate([
            'room_number' => ['required', 'string', 'max:50'],
            'floor' => ['nullable', 'string', 'max:50'],
            'room_type' => ['nullable', 'string', 'max:50'],
            'bed_capacity' => ['required', 'integer', 'min:1'],
            'extra_bed_capacity' => ['nullable', 'integer', 'min:0'],
        ]);

        $room = $hotel->rooms()->create($data);

        return response()->json(['data' => $room], 201);
    }

    public function uploadIdProof(Request $request, RoomEventGuest $roomEventGuest, RoomIdProofStorage $storage): JsonResponse
    {
        $this->authorize('update', $roomEventGuest);
        $guest = $roomEventGuest;
        $request->validate(['file' => ['required', 'file']]);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        try {
            $path = $storage->store($guest, $file);
        } catch (RoomAllocationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => ['stored' => true, 'path_present' => $path !== '']]);
    }

    public function downloadIdProof(RoomEventGuest $roomEventGuest, RoomIdProofStorage $storage): StreamedResponse|JsonResponse
    {
        $this->authorize('view', $roomEventGuest);
        $guest = $roomEventGuest;

        try {
            return $storage->download($guest);
        } catch (RoomAllocationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }
    }
}

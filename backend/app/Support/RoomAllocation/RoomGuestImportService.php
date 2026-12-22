<?php

namespace App\Support\RoomAllocation;

use App\Enums\RoomGuestAllocationStatus;
use App\Enums\RoomGuestType;
use App\Enums\RoomSharingPreference;
use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RoomGuestImportService
{
    public function __construct(private readonly RoomAllocationAccess $access) {}

    /**
     * @return array{created:int, skipped:int, duplicates:int, errors:list<string>}
     */
    public function import(RoomEvent $event, UploadedFile $file, User $actor): array
    {
        if (! $this->access->canManageEvent($actor, $event)) {
            throw new RoomAllocationException('You are not allowed to import guests for this event.');
        }

        $maxBytes = (int) config('room_allocation.import_max_bytes', 2_097_152);
        if ($file->getSize() > $maxBytes) {
            throw new RoomAllocationException('The import file is larger than the allowed size.');
        }

        $rows = $this->rowsFromFile($file);
        $created = 0;
        $skipped = 0;
        $duplicates = 0;
        $errors = [];

        DB::transaction(function () use ($event, $rows, $actor, &$created, &$skipped, &$duplicates, &$errors): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $name = trim((string) ($row['name'] ?? $row['full_name'] ?? ''));
                if ($name === '') {
                    $skipped++;
                    $errors[] = "Row {$line}: guest name is required.";
                    continue;
                }

                $mobile = trim((string) ($row['mobile'] ?? $row['phone'] ?? ''));
                $family = trim((string) ($row['family_group_name'] ?? $row['family'] ?? ''));
                $fingerprint = $this->fingerprint($event->id, $name, $mobile, $family);

                $duplicate = RoomEventGuest::query()
                    ->where('event_id', $event->id)
                    ->where(function ($query) use ($fingerprint, $mobile): void {
                        $query->where('import_fingerprint', $fingerprint);
                        if ($mobile !== '') {
                            $query->orWhere('mobile', $mobile);
                        }
                    })
                    ->exists();

                if ($duplicate) {
                    $duplicates++;
                    continue;
                }

                $male = max(0, (int) ($row['male_count'] ?? 0));
                $female = max(0, (int) ($row['female_count'] ?? 0));
                $total = max(1, (int) ($row['total_persons'] ?? ($male + $female ?: 1)));

                RoomEventGuest::query()->create([
                    'event_id' => $event->id,
                    'name' => $name,
                    'mobile' => $mobile !== '' ? $mobile : null,
                    'address' => trim((string) ($row['address'] ?? '')) ?: null,
                    'family_group_name' => $family !== '' ? $family : null,
                    'guest_reference_id' => trim((string) ($row['guest_reference_id'] ?? '')) ?: null,
                    'guest_type' => $this->guestType((string) ($row['guest_type'] ?? 'family')),
                    'male_count' => $male,
                    'female_count' => $female,
                    'adult_count' => isset($row['adult_count']) ? (int) $row['adult_count'] : null,
                    'child_count' => isset($row['child_count']) ? (int) $row['child_count'] : null,
                    'total_persons' => $total,
                    'sharing_preference' => $this->sharing((string) ($row['sharing_preference'] ?? 'own_family')),
                    'arrival_date' => $row['arrival_date'] ?? $event->arrival_date,
                    'departure_date' => $row['departure_date'] ?? $event->departure_date,
                    'special_instructions' => trim((string) ($row['special_instructions'] ?? '')) ?: null,
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                    'id_proof_type' => trim((string) ($row['id_proof_type'] ?? '')) ?: null,
                    'id_proof_last4' => $this->last4((string) ($row['id_proof_last4'] ?? $row['id_proof_number'] ?? '')),
                    'allocation_status' => RoomGuestAllocationStatus::NotAllocated,
                    'import_fingerprint' => $fingerprint,
                    'missing_mobile_warning' => $mobile === '',
                    'count_inconsistency' => ($male + $female) > 0 && ($male + $female) !== $total,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
                $created++;
            }
        });

        return compact('created', 'skipped', 'duplicates', 'errors');
    }

    public function fingerprint(int $eventId, string $name, string $mobile, string $family): string
    {
        return hash('sha256', $eventId.'|'.mb_strtolower(trim($name)).'|'.preg_replace('/\D+/', '', $mobile).'|'.mb_strtolower(trim($family)));
    }

    /**
     * @return list<array<string, string>>
     */
    private function rowsFromFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));

        return match ($extension) {
            'csv', 'txt' => $this->rowsFromCsv($file->getRealPath() ?: $file->getPathname()),
            'xlsx' => $this->rowsFromXlsx($file->getRealPath() ?: $file->getPathname()),
            default => throw new RoomAllocationException('Upload a CSV or Excel .xlsx guest list.'),
        };
    }

    /**
     * @return list<array<string, string>>
     */
    private function rowsFromCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RoomAllocationException('The import file could not be read.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header) || $header === []) {
            fclose($handle);
            throw new RoomAllocationException('The import file is missing a header row.');
        }

        $keys = array_map(fn ($value) => Str::snake(trim((string) $value)), $header);
        $rows = [];
        while (($data = fgetcsv($handle)) !== false) {
            if ($this->rowIsEmpty($data)) {
                continue;
            }
            $row = [];
            foreach ($keys as $index => $key) {
                $row[$key] = trim((string) ($data[$index] ?? ''));
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return list<array<string, string>>
     */
    private function rowsFromXlsx(string $path): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RoomAllocationException('The Excel file could not be opened.');
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if (is_string($sharedXml) && $sharedXml !== '') {
            $xml = @simplexml_load_string($sharedXml);
            if ($xml !== false) {
                foreach ($xml->si as $item) {
                    $shared[] = trim(html_entity_decode(strip_tags($item->asXML() ?: ''), ENT_QUOTES | ENT_XML1, 'UTF-8'));
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if (! is_string($sheetXml) || $sheetXml === '') {
            throw new RoomAllocationException('The Excel file is missing the first worksheet.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false) {
            throw new RoomAllocationException('The Excel worksheet could not be read.');
        }

        $matrix = [];
        foreach ($sheet->sheetData->row as $row) {
            $line = [];
            foreach ($row->c as $cell) {
                $value = (string) ($cell->v ?? '');
                if ((string) ($cell['t'] ?? '') === 's') {
                    $value = $shared[(int) $value] ?? '';
                }
                $line[] = trim($value);
            }
            if (! $this->rowIsEmpty($line)) {
                $matrix[] = $line;
            }
        }

        if ($matrix === []) {
            throw new RoomAllocationException('The Excel file is empty.');
        }

        $keys = array_map(fn ($value) => Str::snake(trim((string) $value)), array_shift($matrix));
        $rows = [];
        foreach ($matrix as $data) {
            $row = [];
            foreach ($keys as $index => $key) {
                $row[$key] = trim((string) ($data[$index] ?? ''));
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param  list<mixed>  $data
     */
    private function rowIsEmpty(array $data): bool
    {
        foreach ($data as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function guestType(string $value): RoomGuestType
    {
        return RoomGuestType::tryFrom(Str::snake($value)) ?? RoomGuestType::Family;
    }

    private function sharing(string $value): RoomSharingPreference
    {
        return RoomSharingPreference::tryFrom(Str::snake($value)) ?? RoomSharingPreference::OwnFamily;
    }

    private function last4(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if ($digits === '') {
            $trimmed = trim($value);

            return $trimmed === '' ? null : substr($trimmed, -4);
        }

        return substr($digits, -4);
    }
}

<x-filament-panels::page>
    <div class="space-y-8">
        <section>
            <h2 class="text-lg font-semibold">Event summary</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left">
                            <th class="p-2">Event</th>
                            <th class="p-2">Status</th>
                            <th class="p-2">Guests</th>
                            <th class="p-2">Allocations</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->getEventRows() as $row)
                            <tr class="border-t border-gray-200 dark:border-gray-700">
                                <td class="p-2">{{ $row['event'] }}</td>
                                <td class="p-2">{{ $row['status'] }}</td>
                                <td class="p-2">{{ $row['guests'] }}</td>
                                <td class="p-2">{{ $row['allocations'] }}</td>
                            </tr>
                        @empty
                            <tr><td class="p-2" colspan="4">No events yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Room occupancy</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left">
                            <th class="p-2">Hotel</th>
                            <th class="p-2">Room</th>
                            <th class="p-2">Type</th>
                            <th class="p-2">Capacity</th>
                            <th class="p-2">Occupied</th>
                            <th class="p-2">Available</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->getOccupancyRows() as $row)
                            <tr class="border-t border-gray-200 dark:border-gray-700">
                                <td class="p-2">{{ $row['hotel'] }}</td>
                                <td class="p-2">{{ $row['room'] }}</td>
                                <td class="p-2">{{ $row['type'] }}</td>
                                <td class="p-2">{{ $row['capacity'] }}</td>
                                <td class="p-2">{{ $row['occupied'] }}</td>
                                <td class="p-2">{{ $row['available'] }}</td>
                            </tr>
                        @empty
                            <tr><td class="p-2" colspan="6">No rooms yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Guests missing ID confirmation</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left">
                            <th class="p-2">Event</th>
                            <th class="p-2">Guest</th>
                            <th class="p-2">Mobile</th>
                            <th class="p-2">ID proof type</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->getMissingIdRows() as $row)
                            <tr class="border-t border-gray-200 dark:border-gray-700">
                                <td class="p-2">{{ $row['event'] }}</td>
                                <td class="p-2">{{ $row['guest'] }}</td>
                                <td class="p-2">{{ $row['mobile'] }}</td>
                                <td class="p-2">{{ $row['id_proof_type'] }}</td>
                            </tr>
                        @empty
                            <tr><td class="p-2" colspan="4">No missing ID confirmations.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>

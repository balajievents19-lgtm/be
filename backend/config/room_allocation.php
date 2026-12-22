<?php

return [
    /*
    | Reception “key handed over” is an optional organiser flag, not hotel check-in.
    */
    'key_handover_enabled' => (bool) env('ROOM_ALLOCATION_KEY_HANDOVER', true),

    /*
    | Optional “ID checked” flag. Full ID numbers are never stored.
    */
    'id_checked_enabled' => (bool) env('ROOM_ALLOCATION_ID_CHECKED', true),

    'import_max_bytes' => (int) env('ROOM_ALLOCATION_IMPORT_MAX_BYTES', 2_097_152),

    'id_proof_disk' => 'local',

    'id_proof_directory' => 'room-allocation/id-proofs',

    'id_proof_max_kb' => 4096,
];

<?php

namespace App\Models;

use App\Enums\RoomReceiptStatus;
use App\Enums\RoomWhatsAppStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomAllocationReceipt extends Model
{
    protected $fillable = [
        'allocation_id',
        'version',
        'status',
        'message_text',
        'whatsapp_status',
        'whatsapp_opened_at',
        'marked_sent_at',
        'marked_sent_by',
        'superseded_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => RoomReceiptStatus::class,
            'whatsapp_status' => RoomWhatsAppStatus::class,
            'whatsapp_opened_at' => 'datetime',
            'marked_sent_at' => 'datetime',
            'superseded_at' => 'datetime',
        ];
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(RoomAllocation::class, 'allocation_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function markedSentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_sent_by');
    }
}

<?php

namespace App\Models;

use App\Jobs\SendFcmNotificationJob;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Notification $notification): void {
            if (!config('services.firebase.enabled', true)) {
                return;
            }

            SendFcmNotificationJob::dispatch(
                (int) $notification->user_id,
                (string) $notification->title,
                (string) $notification->body,
                [
                    'notification_id' => (string) $notification->id,
                    'category' => (string) $notification->category,
                ]
            )->afterCommit();
        });
    }

    protected $fillable = [
        'user_id',
        'category',
        'title',
        'body',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

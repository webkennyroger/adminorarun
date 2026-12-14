<?php

namespace App\Models;

use App\Support\ContentAccess;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'app_id',
        'title',
        'sport_type',
        'start_time',
        'distance',
        'duration',
        'calories',
        'polylines',
        'privacy',
        'feed_type', // added
        'location',  // added
        'description',
        'mood',
        'media',
        'tagged_users',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'polylines' => 'array',
        'media' => 'array',
        'tagged_users' => 'array',
    ];

    protected static function booted()
    {
        static::deleting(function ($activity) {
            // Use each->delete() to trigger Comment's own deleting event (for replies/likes)
            $activity->comments()->get()->each->delete();
            $activity->allLikes()->delete();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /** Curtidas de contas banidas, suspensas ou inativas não contam (nem aparecem). */
    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable')->whereNotIn('user_id', ContentAccess::hiddenUserIds());
    }

    public function allLikes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function savedItems()
    {
        return $this->morphMany(SavedItem::class, 'saved_item');
    }

    public function segmentEfforts()
    {
        return $this->hasMany(SegmentEffort::class);
    }
}

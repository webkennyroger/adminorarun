<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Billable, HasApiTokens, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'apple_id',
        'avatar',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'image_url',
        'cover_url',
        'nickname',
        'profile_url',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function stories()
    {
        return $this->hasMany(Story::class);
    }

    public function latestStory()
    {
        return $this->hasOne(Story::class)->latestOfMany()->where('expires_at', '>', now());
    }

    /**
     * Get the user's profile image path.
     */
    public function getImageAttribute()
    {
        return $this->profile?->image;
    }

    /**
     * Get the user's profile image URL.
     */
    public function getImageUrlAttribute()
    {
        if ($this->profile?->image) {
            return asset('storage/'.$this->profile->image);
        }

        return $this->avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&color=7F9CF5&background=EBF4FF';
    }

    /**
     * Get the user's cover image URL.
     */
    public function getCoverUrlAttribute()
    {
        if ($this->profile?->cover_image) {
            return asset('storage/'.$this->profile->cover_image);
        }

        return 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=800&q=80';
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function isAdmin(): bool
    {
        return ($this->profile?->role === 'admin') || $this->isSuperAdmin();
    }

    /**
     * Valores de profile.status que impedem o acesso (banimento pelo painel, suspensão e conta desativada).
     */
    public const BLOCKED_STATUSES = ['banned', 'suspended', 'inactive'];

    /**
     * O super-admin é identificado pelo e-mail configurado (config app.super_admin_email), mas só vale com o
     * e-mail verificado: num banco novo, quem cadastrar esse e-mail sem prová-lo não ganha poderes.
     */
    public function isSuperAdmin(): bool
    {
        return $this->email_verified_at !== null && static::isSuperAdminEmail($this->email);
    }

    public static function isSuperAdminEmail(?string $email): bool
    {
        $superAdmin = strtolower(trim((string) config('app.super_admin_email')));

        return $superAdmin !== '' && strtolower(trim((string) $email)) === $superAdmin;
    }

    public function isSuspended(): bool
    {
        return in_array($this->profile?->status, self::BLOCKED_STATUSES, true);
    }

    /**
     * Só contas ativas: sem perfil ou com status fora de BLOCKED_STATUSES (banidas, suspensas e inativas somem
     * das listagens para os outros usuários).
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereDoesntHave('profile', fn ($profile) => $profile->whereIn('status', self::BLOCKED_STATUSES));
    }

    /**
     * Bane a conta: grava profile.status = banned e revoga todos os tokens de API (Sanctum), derrubando as
     * sessões do app imediatamente.
     */
    public function suspend(): void
    {
        $this->profile()->updateOrCreate([], ['status' => 'banned']);
        $this->unsetRelation('profile');
        $this->tokens()->delete();
    }

    public function isManager(): bool
    {
        return $this->profile?->role === 'manager';
    }

    public function hasRole(string $role): bool
    {
        return $this->profile?->role === $role;
    }

    // Legacy support
    public function getIsAdminAttribute(): bool
    {
        return $this->isAdmin();
    }

    public function messagesSent()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function messagesReceived()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function challenges()
    {
        return $this->belongsToMany(Challenge::class)->withPivot('progress', 'status')->withTimestamps();
    }

    public function trainingPlans()
    {
        return $this->belongsToMany(TrainingPlan::class)
            ->withPivot('started_at', 'current_week', 'current_day', 'status')
            ->withTimestamps();
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    // Social Relationships
    public function followers()
    {
        return $this->belongsToMany(User::class, 'followers', 'following_id', 'follower_id')->withTimestamps();
    }

    public function following()
    {
        return $this->belongsToMany(User::class, 'followers', 'follower_id', 'following_id')->withTimestamps();
    }

    public function blockedUsers()
    {
        return $this->belongsToMany(User::class, 'blocked_users', 'user_id', 'blocked_user_id')->withTimestamps();
    }

    public function isFollowing(User $user)
    {
        return $this->following()->where('following_id', $user->id)->exists();
    }

    public function follow(User $user)
    {
        $this->following()->syncWithoutDetaching($user);
    }

    public function unfollow(User $user)
    {
        $this->following()->detach($user);
    }

    /**
     * Get the route key for the model.
     * This makes Laravel use nickname instead of ID in routes.
     */
    public function getRouteKeyName()
    {
        // Check if we're on a profile route
        if (request()->route() && request()->route()->getName() === 'profile.view') {
            return 'profile.nickname';
        }

        return 'id';
    }

    /**
     * Get the user's profile URL with @nickname
     */
    public function getProfileUrlAttribute()
    {
        $nickname = $this->profile?->nickname ?? $this->id;

        return url('/@'.$nickname);
    }

    /**
     * Get the user's nickname or fallback to ID
     */
    public function getNicknameAttribute()
    {
        return $this->profile?->nickname ?? $this->id;
    }
}

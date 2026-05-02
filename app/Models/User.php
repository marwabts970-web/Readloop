<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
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
            'banned_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /** نشاط حديث: آخر طلب خلال N دقيقة */
    public function isRecentlyActive(int $minutes = 5): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->greaterThan(now()->subMinutes($minutes));
    }

    /**
     * @return array{label: string, class: string}
     */
    public function activityStatusBadgeAr(): array
    {
        if ($this->isBanned()) {
            return ['label' => 'محظور', 'class' => 'bg-dark'];
        }

        if ($this->last_seen_at === null) {
            return ['label' => 'لا نشاط مسجل', 'class' => 'bg-secondary'];
        }

        if ($this->isRecentlyActive(5)) {
            return ['label' => 'نشط', 'class' => 'bg-success'];
        }

        return ['label' => 'غائب', 'class' => 'bg-warning text-dark'];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAuthor(): bool
    {
        return $this->role === 'author';
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    /** مستخدم عادي (قراءة، تعليقات، تقييم، ملفه الشخصي) */
    public function isReader(): bool
    {
        return $this->role === 'user';
    }

    /** لوحة إحصائيات المحتوى (للكاتب فقط) */
    public function canAccessAuthorStats(): bool
    {
        return $this->isAuthor();
    }

    /** نشر كتب جديدة — للكاتب فقط */
    public function canPublishBooks(): bool
    {
        return $this->isAuthor();
    }

    public function roleLabelAr(): string
    {
        return match ($this->role) {
            'admin' => 'مدير',
            'author' => 'كاتب',
            default => 'مستخدم',
        };
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'uploaded_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }
}

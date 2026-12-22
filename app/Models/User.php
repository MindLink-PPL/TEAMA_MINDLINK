<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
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
        'role_id',
        'certificate_path',
        'verification_status',
        'rejection_reason',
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
        ];
    }

    /**
     * Automatically keep the 'role' string column and 'role_id' foreign key in sync.
     */
    protected static function booted(): void
    {
        static::saving(fn (User $user) => $user->syncRoleAttributes());
    }

    /**
     * Synchronize the string 'role' column and foreign key 'role_id' before saving.
     */
    private function syncRoleAttributes(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        if ($this->isDirty('role_id') && ! empty($this->role_id)) {
            $this->syncRoleStringFromId();

            return;
        }

        if (! empty($this->attributes['role']) && empty($this->role_id)) {
            $this->syncRoleIdFromString();

            return;
        }

        if (empty($this->role_id) && empty($this->attributes['role'])) {
            $this->assignDefaultStudentRole();
        }
    }

    /**
     * Sync the string 'role' column when 'role_id' was explicitly changed.
     */
    private function syncRoleStringFromId(): void
    {
        $roleModel = Role::find($this->role_id);

        if (! $roleModel) {
            return;
        }

        $this->attributes['role'] = $roleModel->slug === 'user' ? 'student' : $roleModel->slug;
    }

    /**
     * Sync 'role_id' when only the string 'role' attribute was provided.
     */
    private function syncRoleIdFromString(): void
    {
        $rawRole = $this->attributes['role'];
        $slugCandidates = $rawRole === 'student' ? ['user', 'student'] : [$rawRole];
        $roleModel = Role::whereIn('slug', $slugCandidates)->first();

        if (! $roleModel) {
            $defaultSlug = $rawRole === 'student' ? 'user' : $rawRole;
            $roleModel = Role::firstOrCreate(
                ['slug' => $defaultSlug],
                ['name' => ucfirst($rawRole)]
            );
        }

        $this->role_id = $roleModel->id;
    }

    /**
     * Default new users without role/role_id to Student.
     */
    private function assignDefaultStudentRole(): void
    {
        $this->attributes['role'] = 'student';
        $roleModel = Role::whereIn('slug', ['user', 'student'])->first();

        if ($roleModel) {
            $this->role_id = $roleModel->id;
        }
    }

    /**
     * Ensure $user->role returns the Role relationship model when accessed as an object property,
     * while keeping the 'role' database column intact for SQL queries.
     */
    public function getAttribute($key)
    {
        if ($key !== 'role') {
            return parent::getAttribute($key);
        }

        if ($this->relationLoaded('role') || ! empty($this->attributes['role_id'])) {
            return $this->getRelationValue('role');
        }

        if (! empty($this->attributes['role']) && Schema::hasTable('roles')) {
            $raw = $this->attributes['role'];
            $slugs = $raw === 'student' ? ['user', 'student'] : [$raw];

            return Role::whereIn('slug', $slugs)->first();
        }

        return null;
    }

    /**
     * Get the role name string ('admin', 'counsellor', 'student') regardless of how the user was created.
     */
    public function getRoleStringAttribute(): string
    {
        if ($this->isAdmin()) {
            return 'admin';
        }

        if ($this->isCounsellor()) {
            return 'counsellor';
        }

        return 'student';
    }

    /**
     * Articles saved by the user.
     */
    public function savedArticles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'saved_articles', 'user_id', 'article_id')
            ->withPivot('saved_at');
    }

    /**
     * Get the role that this user belongs to.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Get the counselling requests / appointments for this student.
     */
    public function counsellingRequests(): HasMany
    {
        return $this->hasMany(CounsellingRequest::class);
    }

    /**
     * Check if the user has a specific role or one of given roles.
     */
    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        $userSlug = $this->role?->slug ?? ($this->attributes['role'] ?? null);

        if (! $userSlug) {
            return false;
        }

        foreach ($roles as $role) {
            if ($this->roleSlugMatches($userSlug, $role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Match a user's role slug against a target role, including equivalent aliases.
     */
    private function roleSlugMatches(string $userSlug, string $targetRole): bool
    {
        if ($userSlug === $targetRole) {
            return true;
        }

        $aliases = [
            ['student', 'user'],
            ['counsellor', 'manager'],
        ];

        foreach ($aliases as $group) {
            if (in_array($targetRole, $group, true) && in_array($userSlug, $group, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if the user is a counsellor / staff member.
     */
    public function isCounsellor(): bool
    {
        return $this->hasRole(['counsellor', 'manager']);
    }

    /**
     * Check if the user is a student.
     */
    public function isStudent(): bool
    {
        return $this->hasRole(['student', 'user']);
    }

    /**
     * Get the display portal name for the header pill in Figma design.
     */
    public function getPortalNameAttribute(): string
    {
        if ($this->isAdmin()) {
            return 'Admin portal';
        }

        if ($this->isCounsellor()) {
            return 'Counsellor portal';
        }

        return 'Student portal';
    }

    /**
     * Check if the user has a specific permission via their role.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->role) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return $this->role->permissions->contains('slug', $permissionSlug);
    }

    /**
     * Get all permissions associated with the user's role.
     */
    public function getPermissionsAttribute(): Collection
    {
        return $this->role ? $this->role->permissions : new Collection();
    }

    public function forumPosts(): HasMany
    {
        return $this->hasMany(Forum_Post::class, 'user_id');
    }

    public function savedForumPosts(): BelongsToMany
    {
        return $this->belongsToMany(Forum_Post::class, 'forum_saved_posts', 'user_id', 'post_id')
            ->withPivot('saved_at');
    }

    public function forumComments(): HasMany
    {
        return $this->hasMany(Forum_Comment::class, 'user_id');
    }

    public function forumReports(): HasMany
    {
        return $this->hasMany(Forum_Report::class, 'reporter_id');
    }

    public function forumModerationLogs(): HasMany
    {
        return $this->hasMany(Forum_Moderation_Log::class, 'admin_id');
    }
}
<?php

namespace App\Models;

use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'short_name', 'slug', 'color', 'description', 'logo', 'head_name', 'contact_email', 'contact_phone', 'sort_order', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Department $department): void {
            if (blank($department->slug)) {
                $base = Str::slug($department->short_name ?: $department->name) ?: 'department';
                $slug = $base;
                $n = 2;

                while (static::query()->where('slug', $slug)->whereKeyNot($department->getKey())->exists()) {
                    $slug = $base.'-'.$n++;
                }

                $department->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<Department>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Staff (department admins) scoped to this department.
     *
     * @return BelongsToMany<User, $this, DepartmentUser>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->using(DepartmentUser::class)->withTimestamps();
    }
}

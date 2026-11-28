<?php

namespace App\Models;

use App\Enums\TeamGroup;
use Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMember extends Model
{
    /** @use HasFactory<TeamMemberFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'department_id', 'name', 'role', 'group', 'photo', 'bio', 'email', 'phone', 'linkedin_url', 'github_url', 'sort_order', 'is_published'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['group' => TeamGroup::class, 'is_published' => 'boolean'];
    }

    /**
     * The staff account this card was imported from (optional).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}

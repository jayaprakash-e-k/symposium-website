<?php

namespace App\Support;

use App\Models\Broadcast;
use App\Models\Coordinator;
use App\Models\Department;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\GalleryImage;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Speaker;
use App\Models\Sponsor;
use App\Models\TeamMember;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Human-readable names and admin links for audit log subjects.
 */
class AuditSubjects
{
    /**
     * Friendly names for model classes (others fall back to the class basename).
     *
     * @var array<class-string, string>
     */
    private const TYPE_LABELS = [
        Event::class => 'Event',
        EventRegistration::class => 'Registration',
        EventResult::class => 'Result',
        Participant::class => 'Participant',
        Payment::class => 'Payment',
        PaperSubmission::class => 'Paper',
        Department::class => 'Department',
        User::class => 'User',
        Coordinator::class => 'Coordinator',
        EmailTemplate::class => 'Email template',
        Broadcast::class => 'Announcement',
        GalleryImage::class => 'Gallery image',
        Speaker::class => 'Speaker',
        Sponsor::class => 'Sponsor',
        TeamMember::class => 'Team member',
        Role::class => 'Role',
    ];

    /**
     * Attributes tried, in order, to name a record.
     *
     * @var list<string>
     */
    private const LABEL_ATTRIBUTES = ['code', 'name', 'title', 'subject', 'team_name', 'email', 'label'];

    public static function typeLabel(?string $class): string
    {
        if ($class === null || $class === '') {
            return '—';
        }

        $class = Model::getActualClassNameForMorph($class);

        return self::TYPE_LABELS[$class] ?? Str::headline(class_basename($class));
    }

    public static function label(?Model $model): ?string
    {
        if ($model === null) {
            return null;
        }

        $attributes = $model->getAttributes();

        foreach (self::LABEL_ATTRIBUTES as $attribute) {
            $value = $attributes[$attribute] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return Str::limit($value, 80);
            }
        }

        return '#'.FormData::textOf($model->getKey());
    }

    /**
     * Link to the subject's view (or edit) page in the admin panel, when the current user may open it.
     */
    public static function url(?Model $model): ?string
    {
        if ($model === null || ! $model->exists) {
            return null;
        }

        try {
            /** @var class-string<resource>|null $resource */
            $resource = Filament::getModelResource($model);

            if ($resource === null) {
                return null;
            }

            foreach (['view', 'edit'] as $page) {
                if ($resource::hasPage($page) && ($page === 'view' ? $resource::canView($model) : $resource::canEdit($model))) {
                    return $resource::getUrl($page, ['record' => $model]);
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}

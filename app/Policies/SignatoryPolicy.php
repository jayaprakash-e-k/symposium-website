<?php

namespace App\Policies;

use App\Models\Signatory;
use App\Models\User;

class SignatoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.signatures');
    }

    public function view(User $user, Signatory $signatory): bool
    {
        return $user->can('settings.signatures');
    }

    /**
     * See the signature image (Signatures screen and the certificate designer preview).
     */
    public function viewImage(User $user, Signatory $signatory): bool
    {
        return $user->can('settings.signatures') || $user->can('certificates.templates');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.signatures');
    }

    public function update(User $user, Signatory $signatory): bool
    {
        return $user->can('settings.signatures');
    }

    /**
     * Soft delete: documents issued with this signature keep rendering it.
     */
    public function delete(User $user, Signatory $signatory): bool
    {
        return $user->can('settings.signatures');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('settings.signatures');
    }

    public function reorder(User $user): bool
    {
        return $user->can('settings.signatures');
    }

    public function restore(User $user, Signatory $signatory): bool
    {
        return $user->can('settings.signatures');
    }

    public function forceDelete(User $user, Signatory $signatory): bool
    {
        return false;
    }
}

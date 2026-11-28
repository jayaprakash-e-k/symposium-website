<?php

namespace App\Policies;

use App\Models\CertificateTemplate;
use App\Models\User;

class CertificateTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('certificates.templates');
    }

    public function view(User $user, CertificateTemplate $template): bool
    {
        return $user->can('certificates.templates');
    }

    public function create(User $user): bool
    {
        return $user->can('certificates.templates');
    }

    public function update(User $user, CertificateTemplate $template): bool
    {
        return $user->can('certificates.templates');
    }

    /**
     * Templates already used for certificates are kept (re-downloads render with them); deactivate instead.
     */
    public function delete(User $user, CertificateTemplate $template): bool
    {
        return $user->can('certificates.templates') && ! $template->issuedCertificates()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('certificates.templates');
    }
}

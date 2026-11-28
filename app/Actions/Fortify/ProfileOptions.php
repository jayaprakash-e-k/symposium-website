<?php

namespace App\Actions\Fortify;

/**
 * Allowed values for participant academic details.
 */
final class ProfileOptions
{
    /** @var list<string> */
    public const DEGREES = ['BE', 'BTECH', 'ME', 'MTECH', 'BSC', 'MSC', 'BCA', 'MCA', 'DIPLOMA', 'OTHER'];

    /** @var list<string> */
    public const YEARS = ['I', 'II', 'III', 'IV', 'V'];
}

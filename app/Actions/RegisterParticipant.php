<?php

namespace App\Actions;

use App\Enums\ParticipantSource;
use App\Enums\Role;
use App\Models\Participant;
use App\Models\User;
use App\Settings\SymposiumSettings;
use Illuminate\Support\Facades\DB;

class RegisterParticipant
{
    public function __construct(private SymposiumSettings $symposium) {}

    /**
     * @param  array{name: string, email: string, phone?: string|null, password: string, college: string, department: string, degree: string, year_of_study: string, college_roll_no?: string|null}  $data
     */
    public function handle(array $data, ParticipantSource $source = ParticipantSource::Online, bool $markVerified = false): Participant
    {
        return DB::transaction(function () use ($data, $source, $markVerified): Participant {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
            ]);

            if ($markVerified) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $user->assignRole(Role::Participant->value);

            $participant = $user->participant()->create([
                'college' => $data['college'],
                'department' => $data['department'],
                'degree' => $data['degree'],
                'year_of_study' => $data['year_of_study'],
                'college_roll_no' => $data['college_roll_no'] ?? null,
                'source' => $source,
            ]);

            // Derived from the auto-increment key: unique and race-free.
            $participant->forceFill([
                'code' => strtoupper($this->symposium->participant_code_prefix).str_pad((string) $participant->getKey(), 4, '0', STR_PAD_LEFT),
            ])->save();

            return $participant->setRelation('user', $user);
        });
    }
}

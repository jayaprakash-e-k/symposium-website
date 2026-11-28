<?php

namespace App\Actions;

use App\Enums\ParticipantSource;
use App\Enums\Role;
use App\Models\Participant;
use App\Models\User;
use App\Settings\SymposiumSettings;
use App\Support\FormData;
use Illuminate\Support\Facades\DB;

class RegisterParticipant
{
    public function __construct(private SymposiumSettings $symposium) {}

    /**
     * The typed input for handle() from already-validated form or import data.
     *
     * @param  array<string, mixed>  $validated
     * @return array{name: string, email: string, phone: string|null, password: string, college: string, department: string, degree: string, year_of_study: string, college_roll_no: string|null}
     */
    public static function input(array $validated): array
    {
        $input = FormData::from($validated);

        return [
            'name' => $input->string('name'),
            'email' => $input->string('email'),
            'phone' => $input->nullableString('phone'),
            'password' => $input->string('password'),
            'college' => $input->string('college'),
            'department' => $input->string('department'),
            'degree' => $input->string('degree'),
            'year_of_study' => $input->string('year_of_study'),
            'college_roll_no' => $input->nullableString('college_roll_no'),
        ];
    }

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
                'code' => $this->symposium->participantCode($participant->id),
            ])->save();

            return $participant->setRelation('user', $user);
        });
    }
}

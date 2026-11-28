<?php

namespace Database\Seeders;

use App\Enums\Attendance;
use App\Enums\CertificateType;
use App\Enums\CoordinatorPosition;
use App\Enums\EventCategory;
use App\Enums\FeeMode;
use App\Enums\GalleryCategory;
use App\Enums\PaperStatus;
use App\Enums\ParticipantSource;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\TeamGroup;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\CertificateTemplate;
use App\Models\ContactMessage;
use App\Models\Coordinator;
use App\Models\Department;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\Feedback;
use App\Models\GalleryImage;
use App\Models\IssuedCertificate;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\RegistrationMember;
use App\Models\Signatory;
use App\Models\Speaker;
use App\Models\Sponsor;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\Certificates\CertificateIssuer;
use App\Services\Certificates\CertificateRenderer;
use App\Services\Signatures\SignatureDrawing;
use App\Services\Signatures\SignatureImages;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\ContentSettings;
use App\Settings\PaymentSettings;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use App\Settings\SetupSettings;
use App\Settings\SignatureSettings;
use App\Settings\SymposiumSettings;
use App\Support\Branding;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Rich local demo data spanning ~45 days so every page can be previewed.
 *
 *   php artisan migrate:fresh && php artisan db:seed --class=DemoSeeder
 *
 * Timeline (relative to today): registrations open 42 days ago, two pre-events have
 * already happened (attendance, feedback, results), the main symposium is 14–15 days ahead.
 * Every account uses the password "Test@1234".
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Test@1234';

    private CarbonImmutable $now;

    private CarbonImmutable $opens;

    private CarbonImmutable $dayOne;

    private string $passwordHash;

    public function run(): void
    {
        Mail::fake();
        fake()->seed(2026);
        $this->call(RoleSeeder::class);

        $this->now = CarbonImmutable::now()->startOfMinute();
        $this->opens = $this->now->subDays(42)->setTime(9, 0);
        $this->dayOne = $this->now->addDays(14)->setTime(9, 30);
        $this->passwordHash = Hash::make(self::PASSWORD);

        DB::transaction(function (): void {
            $this->settings();
            $staff = $this->staff();
            $departments = $this->departments($staff);
            $events = $this->events($departments, $staff);
            $participants = $this->participants();
            $registrations = $this->registrations($events, $participants);
            $this->payments($participants, $registrations, $staff['admin']);
            $this->papers($events, $registrations, $staff['admin']);
            $this->pastEventActivity($events, $registrations, $staff['coordinator']);
            $this->signatories();
            $this->certificates($staff['admin']);
            $this->website();
            $this->communication($staff['admin'], $participants);
        });

        $this->writeCredits();

        $setup = app(SetupSettings::class);
        $setup->completed_at = $this->opens->subDays(3);
        $setup->completed_by = User::query()->where('email', 'admin@example.com')->first()?->id;
        $setup->save();

        $this->command?->info('Demo data ready. Sign in with admin@example.com / '.self::PASSWORD);
    }

    private function settings(): void
    {
        $branding = app(BrandingSettings::class);
        $branding->college_name = 'Demo College of Engineering';
        $branding->college_short_name = 'DCE';
        $branding->college_tagline = 'An Autonomous Institution · Affiliated to Anna University';
        $branding->college_website = 'https://example.com';
        $branding->college_address = "College Road, Demo City\nTamil Nadu 600001";
        $branding->primary_color = '#4f46e5';
        $branding->secondary_color = '#111827';
        $branding->accent_color = '#f59e0b';
        $branding->footer_credit = 'Built by the Department of CSE.';
        $branding->save();

        $symposium = app(SymposiumSettings::class);
        $symposium->name = 'TECHNOVA';
        $symposium->edition = '2K'.$this->dayOne->format('y');
        $symposium->tagline = 'A National Level Technical Symposium';
        $symposium->description = 'Two days of technical and non-technical events, paper presentations and project showcases for engineering students across the country.';
        $symposium->vision = 'To bring together young technologists to share ideas, compete and learn from one another.';
        $symposium->organizing_departments = 'Departments of CSE, IT, ECE and AI&DS';
        $symposium->venue = 'Main Block, Demo College of Engineering';
        $symposium->participant_code_prefix = 'TNV';
        $symposium->starts_at = $this->dayOne;
        $symposium->ends_at = $this->dayOne->addDay()->setTime(17, 0);
        $symposium->multi_department = true;
        $symposium->save();

        $schedule = app(ScheduleSettings::class);
        $schedule->registration_opens_at = $this->opens;
        $schedule->registration_closes_at = $this->dayOne->subDays(2)->endOfDay();
        $schedule->paper_submission_deadline = $this->dayOne->subDays(5)->endOfDay();
        $schedule->feedback_opens_at = $this->now->subDays(30);
        $schedule->results_announced_at = $this->dayOne->addDay()->setTime(16, 30);
        $schedule->milestones = [
            ['label' => 'Paper selection results', 'date' => $this->dayOne->subDays(4)->setTime(18, 0)->toIso8601String(), 'description' => null],
            ['label' => 'Online quiz (prelims)', 'date' => $this->now->subDays(20)->setTime(19, 0)->toIso8601String(), 'description' => null],
        ];
        $schedule->save();

        $contact = app(ContactSettings::class);
        $contact->email = 'symposium@example.com';
        $contact->phone = '9000000001';
        $contact->faculty_coordinators = [
            ['name' => 'Dr. R. Kavitha', 'phone' => '9000000001', 'role' => 'Convenor'],
            ['name' => 'Prof. S. Murali', 'phone' => '9000000002', 'role' => 'Co-convenor'],
        ];
        $contact->student_coordinators = [
            ['name' => 'Harish K', 'phone' => '9000000003', 'role' => 'Student lead'],
            ['name' => 'Nandhini R', 'phone' => '9000000004', 'role' => 'Events'],
        ];
        $contact->social_links = [
            ['platform' => 'Instagram', 'url' => 'https://instagram.com/example'],
            ['platform' => 'LinkedIn', 'url' => 'https://linkedin.com/company/example'],
            ['platform' => 'WhatsApp', 'url' => 'https://chat.whatsapp.com/example'],
        ];
        $contact->save();

        $registration = app(RegistrationSettings::class);
        $registration->registration_enabled = true;
        $registration->mode = 'online';
        $registration->registration_fee = 20000;
        $registration->require_fee_before_event_registration = false;
        $registration->max_events_per_participant = 4;
        $registration->onspot_self_registration = true;
        $registration->guidelines = "**Carry your college ID card** and participant pass.\n\n- Report 15 minutes before each event.\n- Refreshments and certificates are provided for all participants.\n- The judges' decision is final.";
        $registration->save();

        $payments = app(PaymentSettings::class);
        $payments->online_payments_enabled = filled(config('services.razorpay.key_id'));
        $payments->save();

        $content = app(ContentSettings::class);
        $content->hero_subheading = 'Thirteen events, four departments, one campus. Two days of building, breaking and presenting ideas.';
        $content->about_heading = 'About the symposium';
        $content->about_text = 'TECHNOVA is the annual national level technical symposium of Demo College of Engineering. Compete, collaborate and celebrate technology with students from across the country.';
        $content->announcement_text = 'Paper submissions close in '.(int) round($this->now->diffInDays($this->dayOne->subDays(5)->endOfDay())).' days. Upload your abstract now.';
        $content->announcement_url = null;
        $content->announcement_until = $this->dayOne->subDays(5)->endOfDay();
        $content->highlights = [['value' => '₹1,50,000', 'label' => 'Prize pool'], ['value' => '2 days', 'label' => 'Of non-stop events']];
        $content->show_live_stats = true;
        $content->prizes = [
            ['title' => 'Overall champion', 'amount' => '₹25,000', 'description' => 'Best performing college across all events'],
            ['title' => 'Best paper', 'amount' => '₹15,000', 'description' => 'Chosen by the jury from the paper presentation track'],
            ['title' => 'Project expo winner', 'amount' => '₹15,000', 'description' => 'Most impactful working prototype'],
            ['title' => 'Event winners', 'amount' => '₹5,000', 'description' => 'For first place in every other event'],
        ];
        $content->faqs = [
            ['question' => 'Who can participate?', 'answer' => 'Any undergraduate or postgraduate student from a recognised college. Bring your college ID card.'],
            ['question' => 'Can I take part in more than one event?', 'answer' => 'Yes — up to four events, as long as their timings do not clash.'],
            ['question' => 'How do I pay the registration fee?', 'answer' => 'Online from your dashboard, or at the registration desk on the day.'],
            ['question' => 'Will I get a certificate?', 'answer' => 'Every participant receives a participation certificate. Winners receive merit certificates and prizes.'],
            ['question' => 'Is accommodation provided?', 'answer' => 'Limited accommodation is available for outstation participants on request. Contact the organisers at least a week in advance.'],
        ];
        $content->travel_info = "15 minutes from Demo City bus stand.\nCollege buses leave the railway station at 7:45 AM and 8:15 AM on both days.";
        $content->seo_description = 'TECHNOVA 2K'.$this->dayOne->format('y').' — national level technical symposium at Demo College of Engineering. Paper presentation, project expo, coding and non-technical events.';
        $content->seo_keywords = 'technical symposium, paper presentation, project expo, engineering college events, TECHNOVA';
        $content->save();
    }

    /**
     * @return array{admin: User, coordinator: User}
     */
    private function staff(): array
    {
        $make = function (string $name, string $email, Role $role, ?string $phone = null): User {
            $user = $this->user($name, $email, $phone ?? '9'.fake()->numerify('#########'), $this->opens->subDays(5));
            $user->assignRole($role->value);

            return $user;
        };

        $admin = $make('Symposium Admin', 'admin@example.com', Role::SuperAdmin, '9000000000');
        $make('Office Admin', 'office@example.com', Role::Admin);

        $coordinators = [
            ['Dr. R. Kavitha', 'faculty.overall@example.com', CoordinatorPosition::Faculty, Role::OverallCoordinator],
            ['Prof. S. Murali', 'faculty.ppt@example.com', CoordinatorPosition::Faculty, Role::Coordinator],
            ['Harish K', 'coord.ppt@example.com', CoordinatorPosition::Student, Role::Coordinator],
            ['Nandhini R', 'coord.debug@example.com', CoordinatorPosition::Student, Role::Coordinator],
            ['Praveen S', 'coord.quiz@example.com', CoordinatorPosition::Student, Role::Coordinator],
            ['Swetha M', 'coord.hunt@example.com', CoordinatorPosition::Student, Role::Coordinator],
        ];

        $created = [];

        foreach ($coordinators as [$name, $email, $position, $role]) {
            $user = $make($name, $email, $role);
            Coordinator::query()->create(['user_id' => $user->id, 'identifier' => strtoupper(Str::random(6)), 'department' => 'CSE', 'position' => $position]);
            $created[$email] = $user;
        }

        foreach (['hod.it@example.com' => 'Dr. Meena Rajan', 'hod.ece@example.com' => 'Dr. Arul Prakash'] as $email => $name) {
            $created[$email] = $make($name, $email, Role::DepartmentAdmin);
        }

        $coordinator = $created['coord.debug@example.com'] ?? throw new RuntimeException('The demo coordinator was not created.');

        return ['admin' => $admin, 'coordinator' => $coordinator] + $created;
    }

    /**
     * @param  array<string, User>  $staff
     * @return Collection<string, Department>
     */
    private function departments(array $staff): Collection
    {
        $departments = collect([
            ['Computer Science and Engineering', 'CSE', '#4f46e5', 'Dr. R. Kavitha'],
            ['Information Technology', 'IT', '#0891b2', 'Dr. Meena Rajan'],
            ['Electronics and Communication Engineering', 'ECE', '#db2777', 'Dr. Arul Prakash'],
            ['Artificial Intelligence and Data Science', 'AI&DS', '#16a34a', 'Dr. Lakshmi Narayanan'],
        ])->mapWithKeys(fn (array $d, int $i) => [$d[1] => Department::query()->create([
            'name' => $d[0],
            'short_name' => $d[1],
            'color' => $d[2],
            'head_name' => $d[3],
            'description' => fake()->sentence(18),
            'contact_email' => Str::lower(Str::replace('&', '', $d[1])).'@example.com',
            'contact_phone' => '90000001'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'sort_order' => $i,
        ])]);

        $this->required($departments->get('IT'), 'IT department')->users()->attach($staff['hod.it@example.com']);
        $this->required($departments->get('ECE'), 'ECE department')->users()->attach($staff['hod.ece@example.com']);

        return $departments;
    }

    /**
     * @param  Collection<string, Department>  $departments
     * @param  array<string, User>  $staff
     * @return Collection<string, Event>
     */
    private function events(Collection $departments, array $staff): Collection
    {
        $d1 = $this->dayOne;
        $d2 = $this->dayOne->addDay()->setTime(9, 30);

        $rows = [
            // name, category, dept, team?, min, max, fee, mode, papers, start, venue, featured
            ['Paper Presentation', EventCategory::Technical, 'CSE', true, 1, 3, 20000, FeeMode::PerTeam, true, $d1->addMinutes(30), 'Seminar Hall 1', true],
            ['Project Expo', EventCategory::Technical, 'AI&DS', true, 2, 4, 30000, FeeMode::PerTeam, false, $d1->addMinutes(60), 'Main Block Lab 2', true],
            ['Code Debugging', EventCategory::Technical, 'CSE', false, 1, 1, 10000, FeeMode::PerMember, false, $d1->addMinutes(90), 'CSE Lab 1', false],
            ['Hackathon Sprint', EventCategory::Technical, 'IT', true, 2, 4, 40000, FeeMode::PerTeam, false, $d1->addMinutes(120), 'IT Innovation Hub', true],
            ['Circuit Debugging', EventCategory::Technical, 'ECE', false, 1, 1, 10000, FeeMode::PerMember, false, $d1->addMinutes(150), 'ECE Lab 3', false],
            ['Technical Quiz', EventCategory::Technical, 'IT', true, 2, 2, 0, FeeMode::PerTeam, false, $d2, 'Seminar Hall 2', false],
            ['Web Design', EventCategory::Technical, 'CSE', false, 1, 1, 0, FeeMode::PerTeam, false, $d2->addMinutes(60), 'CSE Lab 3', false],
            ['Data Science Challenge', EventCategory::Technical, 'AI&DS', true, 1, 2, 15000, FeeMode::PerTeam, false, $d2->addMinutes(90), 'AI Lab', false],
            ['Connexions', EventCategory::NonTechnical, 'AI&DS', true, 2, 2, 0, FeeMode::PerTeam, false, $d1->addMinutes(240), 'Classroom 204', false],
            ['Treasure Hunt', EventCategory::NonTechnical, 'CSE', true, 2, 4, 5000, FeeMode::PerMember, false, $d2->addMinutes(240), 'Campus Grounds', false],
            ['Photography', EventCategory::NonTechnical, 'ECE', false, 1, 1, 0, FeeMode::PerTeam, false, $d1->addMinutes(45), 'Anywhere on campus', false],
            // Already happened: drive attendance, feedback and results pages.
            ['Online Quiz Prelims', EventCategory::Technical, 'IT', false, 1, 1, 0, FeeMode::PerTeam, false, $this->now->subDays(20)->setTime(19, 0), 'Online', false],
            ['IoT Workshop', EventCategory::Technical, 'ECE', false, 1, 1, 0, FeeMode::PerTeam, false, $this->now->subDays(9)->setTime(10, 0), 'ECE Seminar Hall', false],
        ];

        $events = collect($rows)->mapWithKeys(fn (array $e, int $i) => [$e[0] => Event::query()->create([
            'name' => $e[0],
            'category' => $e[1],
            'department_id' => $this->required($departments->get($e[2]), 'department '.$e[2])->id,
            'department' => $e[2],
            'is_team' => $e[3],
            'min_team_size' => $e[4],
            'max_team_size' => $e[5],
            'fee' => $e[6],
            'fee_mode' => $e[7],
            'accepts_papers' => $e[8],
            'starts_at' => $e[9],
            'ends_at' => $e[9]->addMinutes([60, 90, 120][fake()->numberBetween(0, 2)]),
            'venue' => $e[10],
            'is_featured' => $e[11],
            'capacity' => $e[3] ? 40 : 120,
            'description' => fake()->paragraphs(2, true),
            'rules' => "1. Carry your participant pass.\n2. Report 15 minutes early.\n3. Use of phones is not allowed unless stated.\n4. The judges' decision is final.",
            'sort_order' => $i,
        ])]);

        $assign = [
            'faculty.ppt@example.com' => ['Paper Presentation'],
            'coord.ppt@example.com' => ['Paper Presentation', 'Project Expo'],
            'coord.debug@example.com' => ['Code Debugging', 'Web Design', 'IoT Workshop'],
            'coord.quiz@example.com' => ['Technical Quiz', 'Online Quiz Prelims'],
            'coord.hunt@example.com' => ['Treasure Hunt', 'Connexions'],
        ];

        foreach ($assign as $email => $names) {
            $this->required($staff[$email]->coordinator, 'coordinator '.$email)->events()->sync($events->only($names)->pluck('id')->all());
        }

        return $events;
    }

    /**
     * ~180 participants whose sign-ups ramp up towards the registration deadline.
     *
     * @return Collection<int, Participant>
     */
    private function participants(): Collection
    {
        $colleges = [
            'Sunrise Institute of Technology', 'Greenfield College of Engineering', 'Riverside Engineering College',
            'Hilltop Institute of Technology', 'Lakeview College of Technology', 'Demo College of Engineering',
            'Coastal Institute of Engineering', 'Northstar College of Technology',
        ];
        $departments = ['Computer Science and Engineering', 'Information Technology', 'Electronics and Communication Engineering', 'Artificial Intelligence and Data Science', 'Mechanical Engineering'];
        $span = $this->opens->diffInMinutes($this->now);

        return collect(range(1, 180))->map(function (int $n) use ($colleges, $departments, $span): Participant {
            // Skew towards recent days (sqrt distribution) to mimic a deadline rush.
            $joinedAt = $this->opens->addMinutes((int) ($span * sqrt(fake()->randomFloat(4, 0, 1))));
            $verified = $n % 23 !== 0;

            $user = $this->user(fake('en_IN')->name(), sprintf('student%02d@example.com', $n), '9'.str_pad((string) (100000000 + $n), 9, '0', STR_PAD_LEFT), $joinedAt, $verified);
            $user->assignRole(Role::Participant->value);

            $participant = new Participant([
                'college' => $colleges[$n % count($colleges)],
                'department' => fake()->randomElement($departments),
                'degree' => fake()->randomElement(['BE', 'BE', 'BTECH', 'ME', 'MCA']),
                'year_of_study' => fake()->randomElement(['II', 'III', 'III', 'IV']),
                'college_roll_no' => fake()->numerify('2#').strtoupper(fake()->lexify('??')).fake()->numerify('###'),
                'source' => $n % 17 === 0 ? ParticipantSource::Onspot : ParticipantSource::Online,
            ]);
            $participant->user()->associate($user);
            $participant->forceFill(['created_at' => $joinedAt, 'updated_at' => $joinedAt])->save();
            $participant->forceFill(['code' => 'TNV'.str_pad((string) $participant->id, 4, '0', STR_PAD_LEFT)])->saveQuietly();

            return $participant;
        });
    }

    /**
     * @param  Collection<string, Event>  $events
     * @param  Collection<int, Participant>  $participants
     * @return Collection<int, EventRegistration>
     */
    private function registrations(Collection $events, Collection $participants): Collection
    {
        $registrations = collect();
        $taken = [];
        $verified = $participants->filter(fn (Participant $p) => $p->user->email_verified_at !== null)->values();

        foreach ($events as $event) {
            $target = $this->startOf($event)->isPast() ? fake()->numberBetween(25, 40) : fake()->numberBetween(8, $event->is_team ? 14 : 30);
            $pool = $verified->shuffle();

            for ($i = 0; $i < $target && $pool->isNotEmpty(); $i++) {
                $size = $event->is_team ? fake()->numberBetween($event->min_team_size, $event->max_team_size) : 1;
                $team = collect();

                while ($team->count() < $size && $pool->isNotEmpty()) {
                    $candidate = $pool->shift();

                    if ($candidate === null) {
                        break;
                    }

                    if (! isset($taken[$event->id][$candidate->id]) && count(array_filter($taken, fn ($set) => isset($set[$candidate->id]))) < 4) {
                        $team->push($candidate);
                    }
                }

                if ($team->count() < $event->min_team_size) {
                    break;
                }

                $leader = $team->first();
                $at = CarbonImmutable::parse($team->max(fn (Participant $p) => $p->created_at))->addHours(fake()->numberBetween(1, 72));
                $at = $at->greaterThan($this->now) ? $this->now->subMinutes(fake()->numberBetween(5, 600)) : $at;
                $amount = $event->feeFor($team->count());

                $registration = new EventRegistration([
                    'event_id' => $event->id,
                    'leader_id' => $leader->id,
                    'team_name' => $event->is_team ? $this->teamName() : null,
                    'status' => $amount > 0 && fake()->boolean(15) ? RegistrationStatus::PendingPayment : RegistrationStatus::Confirmed,
                ]);
                $registration->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

                foreach ($team as $member) {
                    $registration->members()->forceCreate(['event_id' => $event->id, 'participant_id' => $member->id, 'created_at' => $at, 'updated_at' => $at]);
                    $taken[$event->id][$member->id] = true;
                }

                $registrations->push($registration->setRelation('event', $event));
            }
        }

        return $registrations;
    }

    /**
     * @param  Collection<int, Participant>  $participants
     * @param  Collection<int, EventRegistration>  $registrations
     */
    private function payments(Collection $participants, Collection $registrations, User $admin): void
    {
        foreach ($participants as $i => $participant) {
            if ($participant->user->email_verified_at === null || fake()->boolean(35)) {
                continue;
            }

            $online = fake()->boolean(70);
            $paidAt = CarbonImmutable::parse($participant->created_at)->addHours(fake()->numberBetween(1, 96))->min($this->now);
            $this->payment($participant, $participant, PaymentPurpose::RegistrationFee, 20000, $online ? PaymentMethod::Razorpay : PaymentMethod::Onspot, $paidAt, $online ? null : $admin);
            $participant->forceFill(['fee_paid_at' => $paidAt])->saveQuietly();
        }

        // One failed online attempt to show the status.
        $this->payment($this->required($participants->get(3), 'participant 4'), $this->required($participants->get(3), 'participant 4'), PaymentPurpose::RegistrationFee, 20000, PaymentMethod::Razorpay, $this->now->subDays(2), null, PaymentStatus::Failed);

        foreach ($registrations as $registration) {
            $amount = $registration->event->feeFor($registration->members()->count());

            if ($amount === 0 || $registration->status === RegistrationStatus::PendingPayment) {
                continue;
            }

            $paidAt = CarbonImmutable::parse($registration->created_at)->addMinutes(fake()->numberBetween(2, 300))->min($this->now);
            $this->payment($registration->leader, $registration, PaymentPurpose::EventFee, $amount, fake()->boolean(75) ? PaymentMethod::Razorpay : PaymentMethod::Onspot, $paidAt, null);
        }
    }

    private function payment(Participant $payer, Participant|EventRegistration $payable, PaymentPurpose $purpose, int $amount, PaymentMethod $method, CarbonImmutable $at, ?User $recorder, PaymentStatus $status = PaymentStatus::Paid): void
    {
        $payment = new Payment(['participant_id' => $payer->id, 'purpose' => $purpose, 'amount' => $amount, 'currency' => 'INR', 'method' => $method]);
        $payment->payable()->associate($payable);
        $payment->forceFill([
            'status' => $status,
            'gateway_order_id' => $method === PaymentMethod::Razorpay ? 'order_demo'.Str::random(10) : null,
            'gateway_payment_id' => $method === PaymentMethod::Razorpay && $status === PaymentStatus::Paid ? 'pay_demo'.Str::random(10) : null,
            'recorded_by' => $recorder?->id,
            'paid_at' => $status === PaymentStatus::Paid ? $at : null,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();
    }

    /**
     * @param  Collection<string, Event>  $events
     * @param  Collection<int, EventRegistration>  $registrations
     */
    private function papers(Collection $events, Collection $registrations, User $reviewer): void
    {
        $topics = [
            'Edge AI for crop disease detection', 'Blockchain-based academic credential verification', 'Federated learning for privacy-preserving healthcare',
            'Low-cost LiDAR mapping for indoor robots', 'Explainable fraud detection in UPI transactions', 'Energy-aware scheduling for IoT sensor networks',
            'Tamil speech recognition with small transformers', 'Smart traffic signals using reinforcement learning', 'Detecting deepfakes with frequency analysis',
            'Predictive maintenance for textile looms', 'Accessible campus navigation for the visually impaired', 'Carbon footprint estimation from satellite imagery',
            'Secure OTP delivery over unreliable networks', 'Digital twins for small manufacturing units',
        ];

        $paperRegistrations = $registrations->filter(fn (EventRegistration $r) => $r->event_id === $this->required($events->get('Paper Presentation'), 'Paper Presentation')->id)->values();

        foreach ($paperRegistrations as $i => $registration) {
            if (! isset($topics[$i])) {
                break;
            }

            $status = match (true) {
                $i < 5 => PaperStatus::Selected,
                $i < 8 => PaperStatus::Rejected,
                default => PaperStatus::Pending,
            };
            $submittedAt = CarbonImmutable::parse($registration->created_at)->addDays(fake()->numberBetween(1, 6))->min($this->now->subHours(3));
            $path = 'papers/'.$registration->event_id.'/'.Str::random(40).'.pdf';
            Storage::disk('local')->put($path, $this->placeholderPdf($topics[$i]));

            $paper = new PaperSubmission([
                'event_registration_id' => $registration->id,
                'event_id' => $registration->event_id,
                'title' => $topics[$i],
                'abstract' => fake()->paragraphs(3, true),
                'file_path' => $path,
                'original_name' => Str::slug($topics[$i]).'.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 48_000 + $i * 1_337,
                'status' => $status,
            ]);
            $paper->forceFill([
                'reviewed_by' => $status === PaperStatus::Pending ? null : $reviewer->id,
                'reviewed_at' => $status === PaperStatus::Pending ? null : $submittedAt->addDays(2)->min($this->now),
                'created_at' => $submittedAt,
                'updated_at' => $submittedAt,
            ])->save();
        }
    }

    /**
     * Attendance, check-ins, feedback and results for the events that already happened.
     *
     * @param  Collection<string, Event>  $events
     * @param  Collection<int, EventRegistration>  $registrations
     */
    private function pastEventActivity(Collection $events, Collection $registrations, User $coordinator): void
    {
        foreach ($events->filter(fn (Event $e) => $this->startOf($e)->isPast()) as $event) {
            $eventRegistrations = $registrations->where('event_id', $event->id)->values();

            foreach ($eventRegistrations as $registration) {
                foreach ($registration->members as $member) {
                    $present = fake()->boolean(85);
                    $member->forceFill(['attendance' => $present ? Attendance::Present : Attendance::Absent])->saveQuietly();

                    if ($present && $member->participant->checked_in_at === null) {
                        $member->participant->forceFill(['checked_in_at' => $this->startOf($event)->subMinutes(fake()->numberBetween(5, 40)), 'checked_in_by' => $coordinator->id])->saveQuietly();
                    }

                    if ($present && fake()->boolean(70)) {
                        $at = $this->startOf($event)->addHours(fake()->numberBetween(2, 48));
                        Feedback::query()->forceCreate([
                            'event_id' => $event->id,
                            'participant_id' => $member->participant_id,
                            'rating' => fake()->randomElement([3, 4, 4, 4, 5, 5, 5]),
                            'comments' => fake()->boolean(50) ? fake()->randomElement(['Well organised!', 'Great questions, loved it.', 'Could start on time.', 'Excellent hands-on session.', 'The venue was a bit crowded.']) : null,
                            'created_at' => $at,
                            'updated_at' => $at,
                        ]);
                    }
                }
            }

            foreach ($eventRegistrations->shuffle()->take(3)->values() as $position => $registration) {
                EventResult::query()->forceCreate([
                    'event_id' => $event->id,
                    'position' => $position + 1,
                    'event_registration_id' => $registration->id,
                    'notified_at' => $this->startOf($event)->addDay(),
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Certificates (templates + certificates for past events)
    |--------------------------------------------------------------------------
    | Public so it can also be run on its own against existing demo data:
    | php artisan tinker --execute '(new Database\Seeders\DemoSeeder)->certificates();'
    */

    public function certificates(?User $admin = null): void
    {
        $admin ??= User::query()->where('email', 'admin@example.com')->first();
        $branding = app(BrandingSettings::class);
        $primary = Branding::color($branding->primary_color, '#4f46e5');
        $accent = Branding::color($branding->accent_color, '#f59e0b');

        // Each template owns its background file (deleting a template deletes its file).
        $backgroundImage = $this->certificateBackground($primary, $accent);
        $background = 'certificates/backgrounds/demo-participation.jpg';
        $winnerBackground = 'certificates/backgrounds/demo-winner.jpg';
        Storage::disk('public')->put($background, $backgroundImage);
        Storage::disk('public')->put($winnerBackground, $backgroundImage);

        $field = fn (string $content, float $y, float $size, string $font = 'sans', bool $bold = false, string $color = '#374151', bool $uppercase = false, float $x = 30, float $width = 237): array => [
            'content' => $content, 'x_mm' => $x, 'y_mm' => $y, 'width_mm' => $width, 'font' => $font, 'size_pt' => $size,
            'bold' => $bold, 'italic' => false, 'color' => $color, 'align' => 'center', 'uppercase' => $uppercase,
        ];
        $header = [
            $field('{{ college.name }}', 24, 15, 'serif', true, '#111827'),
            $field('{{ symposium.full_name }} · {{ symposium.dates }}', 32.5, 10, 'sans', false, $primary, true),
        ];
        $signatures = $this->demoSignatureSlots();
        $footer = [
            ...($signatures === [] ? [
                $field('Event Coordinator', 176, 9, 'sans', false, '#4b5563', true, 38, 70),
                $field('Principal', 176, 9, 'sans', false, '#4b5563', true, 126, 70),
            ] : []),
            $field('{{ certificate.code }}', 174, 7, 'mono', false, '#6b7280', false, 226, 50),
        ];

        $participation = CertificateTemplate::query()->updateOrCreate(['name' => 'Demo · Participation'], [
            'type' => CertificateType::Participation,
            'orientation' => 'landscape',
            'background' => $background,
            'fields' => [
                ...$header,
                $field('Certificate of Participation', 52, 30, 'serif', true, '#111827', true),
                $field('This is proudly presented to', 72, 10, 'sans', false, '#6b7280', true),
                $field('{{ participant.name }}', 84, 32, 'serif', true, $primary),
                $field('of {{ participant.college }} ({{ participant.department }})', 104, 12),
                $field('for participating in {{ event.name }} held on {{ event.date }}.', 112, 12),
                ...$footer,
            ],
            'qr' => ['enabled' => true, 'x_mm' => 240, 'y_mm' => 150, 'size_mm' => 23],
            'signatures' => $signatures,
            'is_default' => true,
            'is_active' => true,
        ]);

        $winner = CertificateTemplate::query()->updateOrCreate(['name' => 'Demo · Winner'], [
            'type' => CertificateType::Winner,
            'orientation' => 'landscape',
            'background' => $winnerBackground,
            'fields' => [
                ...$header,
                $field('Certificate of Merit', 52, 30, 'serif', true, '#111827', true),
                $field('This is proudly presented to', 72, 10, 'sans', false, '#6b7280', true),
                $field('{{ participant.name }}', 84, 32, 'serif', true, $primary),
                $field('of {{ participant.college }}, for securing', 104, 12),
                $field('{{ position }}', 113, 18, 'serif', true, '#111827', true),
                $field('in {{ event.name }} held on {{ event.date }}.', 124, 12),
                ...$footer,
            ],
            'qr' => ['enabled' => true, 'x_mm' => 240, 'y_mm' => 150, 'size_mm' => 23],
            'signatures' => $signatures,
            'is_default' => true,
            'is_active' => true,
        ]);

        $issuer = app(CertificateIssuer::class);

        foreach (Event::query()->where('starts_at', '<', now())->orderBy('starts_at')->get() as $event) {
            $issuer->issueParticipation($event, $admin);
            $issuer->issueWinners($event, $admin);

            IssuedCertificate::query()->where('event_id', $event->id)->update([
                'issued_at' => $this->startOf($event)->addDays(2)->setTime(17, 0),
                'emailed_at' => $this->startOf($event)->addDays(2)->setTime(17, 5),
            ]);
        }

        $this->command?->info('Certificates: '.IssuedCertificate::query()->count().' issued with "'.$participation->name.'" and "'.$winner->name.'".');
    }

    /*
    |--------------------------------------------------------------------------
    | Signatories (signature images for certificates, letters and receipts)
    |--------------------------------------------------------------------------
    | Public so it can be applied to existing demo data without reseeding:
    | php artisan tinker --execute '(new Database\Seeders\DemoSeeder)->signatories(); (new Database\Seeders\DemoSeeder)->certificates();'
    */

    public function signatories(): void
    {
        $people = [
            ['Dr. R. Kavitha', 'Convenor & HOD – CSE', '#1e3a8a'],
            ['Dr. S. Anand', 'Principal', '#111827'],
            ['Prof. M. Lakshmi', 'Treasurer', '#1e40af'],
        ];

        $ids = [];

        foreach ($people as $i => [$name, $designation, $ink]) {
            $path = Signatory::DIRECTORY.'/demo-'.Str::slug($name).'.png';
            Storage::disk(Signatory::DISK)->put($path, SignatureDrawing::png($name, hex: $ink));

            $ids[] = Signatory::query()->updateOrCreate(['name' => $name], [
                'designation' => $designation, 'signature_path' => $path, 'is_active' => true, 'sort_order' => $i,
            ])->id;
        }

        $settings = app(SignatureSettings::class);
        $settings->certificate_signatory_ids = [$ids[0], $ids[1]];
        $settings->letter_signatory_ids = [$ids[0], $ids[1]];
        $settings->receipt_signatory_id = $ids[2];
        $settings->save();

        // Certificates issued before signatures existed now carry them too.
        $renderer = app(CertificateRenderer::class);

        IssuedCertificate::query()->with('template')->whereNull('signatory_ids')->each(function (IssuedCertificate $certificate) use ($renderer): void {
            $certificate->forceFill(['signatory_ids' => $renderer->currentSignatoryIds($certificate->template)])->saveQuietly();
        });
    }

    /**
     * Signature slots (each with its own line) for the first two certificate signatories.
     *
     * @return list<array<string, mixed>>
     */
    private function demoSignatureSlots(): array
    {
        $ids = app(SignatureImages::class)->configuredIds('certificate');

        return array_values(collect([38, 126])->take(count($ids))->values()->map(fn (int $x, int $i): array => [
            'signatory_id' => $ids[$i], 'x_mm' => $x, 'y_mm' => 147, 'width_mm' => 70, 'height_mm' => 14, 'size_pt' => 8,
            'font' => 'sans', 'color' => '#374151', 'align' => 'center', 'show_name' => true, 'show_designation' => true, 'show_line' => true,
        ])->all());
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function rgb(string $hex): array
    {
        return [intval(substr($hex, 1, 2), 16), intval(substr($hex, 3, 2), 16), intval(substr($hex, 5, 2), 16)];
    }

    /**
     * Allocate a colour (channels clamped to 0–255, alpha to 0–127).
     */
    private function colour(\GdImage $image, int $red, int $green, int $blue, ?int $alpha = null): int
    {
        $clamp = fn (int $value): int => max(0, min(255, $value));
        $colour = $alpha === null
            ? imagecolorallocate($image, $clamp($red), $clamp($green), $clamp($blue))
            : imagecolorallocatealpha($image, $clamp($red), $clamp($green), $clamp($blue), max(0, min(127, $alpha)));

        if ($colour === false) {
            throw new RuntimeException('Could not allocate a colour for a demo image.');
        }

        return $colour;
    }

    /**
     * A4 landscape certificate background (150 dpi) drawn with GD: paper tone, guilloche bands,
     * double border in the brand colours (signature slots draw their own lines).
     */
    private function certificateBackground(string $primary, string $accent): string
    {
        $w = 1754;
        $h = 1240;
        $px = fn (float $mm): int => (int) round($mm / 297 * $w);
        $image = imagecreatetruecolor($w, $h);
        imageantialias($image, true);
        [$pr, $pg, $pb] = $this->rgb($primary);
        [$ar, $ag, $ab] = $this->rgb($accent);

        imagefill($image, 0, 0, $this->colour($image, 252, 250, 245));

        // Fine guilloche waves along the top and bottom bands.
        $wave = $this->colour($image, $pr, $pg, $pb, 112);
        foreach ([[$px(14), $px(30)], [$h - $px(30), $h - $px(14)]] as [$top, $bottom]) {
            $mid = ($top + $bottom) / 2;
            $amp = ($bottom - $top) / 2;

            for ($k = 0; $k < 9; $k++) {
                $prev = null;

                for ($x = $px(14); $x <= $w - $px(14); $x += 3) {
                    $y = (int) round($mid + $amp * sin($x / 38 + $k * 0.7) * cos($x / 211 + $k));

                    if ($prev !== null) {
                        imageline($image, $prev[0], $prev[1], $x, $y, $wave);
                    }

                    $prev = [$x, $y];
                }
            }
        }

        // Faint watermark rings in the centre.
        $ring = $this->colour($image, $ar, $ag, $ab, 118);
        for ($r = 160; $r <= 560; $r += 22) {
            imageellipse($image, (int) ($w / 2), (int) ($h / 2 + 40), $r * 2, $r * 2, $ring);
        }

        // Double border.
        imagesetthickness($image, 10);
        imagerectangle($image, $px(9), $px(9), $w - $px(9), $h - $px(9), $this->colour($image, $pr, $pg, $pb));
        imagesetthickness($image, 3);
        imagerectangle($image, $px(13), $px(13), $w - $px(13), $h - $px(13), $this->colour($image, $ar, $ag, $ab));

        // Corner ornaments.
        $corner = $this->colour($image, $ar, $ag, $ab);
        imagesetthickness($image, 2);
        foreach ([[$px(13), $px(13), 1, 1], [$w - $px(13), $px(13), -1, 1], [$px(13), $h - $px(13), 1, -1], [$w - $px(13), $h - $px(13), -1, -1]] as [$cx, $cy, $dx, $dy]) {
            for ($i = 1; $i <= 3; $i++) {
                $o = $i * 14;
                imagerectangle($image, min($cx, $cx + $dx * $o), min($cy, $cy + $dy * $o), max($cx, $cx + $dx * $o), max($cy, $cy + $dy * $o), $corner);
            }
        }

        // Rule under the heading.
        imagesetthickness($image, 2);
        imageline($image, $px(118), $px(46), $w - $px(118), $px(46), $this->colour($image, $ar, $ag, $ab));

        ob_start();
        imagejpeg($image, null, 88);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    private function website(): void
    {
        foreach ([
            ['Dr. Ananya Iyer', 'Principal Scientist', 'National Space Research Lab', 'Building reliable software for spacecraft', 0],
            ['Karthik Raman', 'Founder & CEO', 'Lattice Robotics', 'From student project to robotics startup', 1],
            ['Prof. Fatima Sheikh', 'Professor of Computer Science', 'Institute of Advanced Computing', 'Where AI research is heading next', 0],
            ['Rohan Mehta', 'Staff Engineer', 'Payments at Scale', 'Designing systems that move money safely', 1],
        ] as $i => [$name, $designation, $organisation, $talk, $day]) {
            Speaker::query()->create([
                'photo' => $this->avatar('notionists', $name, 'speakers/demo-'.($i + 1).'.png'),
                'name' => $name, 'designation' => $designation, 'organisation' => $organisation,
                'bio' => fake()->paragraph(), 'talk_title' => $talk,
                'talk_at' => $this->dayOne->addDays($day)->setTime(11 + $i, 0), 'sort_order' => $i,
            ]);
        }

        foreach ([['Lattice Robotics', 'title'], ['Northwind Software', 'gold'], ['Bluepeak Labs', 'gold'], ['Cedar Systems', 'silver'], ['Quanta Print', 'silver'], ['Campus Café', 'partner'], ['Demo City FM', 'partner'], ['CodeClub India', 'partner']] as $i => [$name, $tier]) {
            Sponsor::query()->create(['name' => $name, 'url' => 'https://example.com', 'tier' => $tier, 'sort_order' => $i, 'logo' => $i < 4 ? $this->avatar('shapes', $name, 'sponsors/demo-'.($i + 1).'.png') : null]);
        }

        $content = app(ContentSettings::class);
        $content->hero_image = $this->photo(180, 'branding/demo-hero.jpg', 2000, 1100, 99);
        $content->save();

        foreach (Department::query()->get() as $department) {
            $department->update(['logo' => $this->avatar('shapes', $department->short_name, 'departments/demo-'.Str::slug($department->short_name).'.png')]);
        }

        $this->team();

        $palettes = [['#4f46e5', '#f59e0b'], ['#0891b2', '#f43f5e'], ['#16a34a', '#facc15'], ['#db2777', '#38bdf8'], ['#111827', '#f59e0b'], ['#7c3aed', '#22d3ee']];

        $picsum = [0, 1, 2, 3, 5, 6, 20, 48, 60, 119];

        foreach (range(1, 10) as $i) {
            $path = $this->photo($picsum[$i - 1], 'gallery/demo-'.$i.'.jpg', 1600, 1067, $i);
            GalleryImage::query()->create(['path' => $path, 'category' => $i > 7 ? GalleryCategory::Winners : GalleryCategory::Gallery, 'caption' => $i > 7 ? 'Winners, last edition' : 'TECHNOVA, last edition', 'sort_order' => $i]);
        }

        foreach (range(1, 12) as $i) {
            $at = $this->opens->addHours(fake()->numberBetween(0, (int) $this->opens->diffInHours($this->now)));
            ContactMessage::query()->forceCreate([
                'name' => fake('en_IN')->name(), 'email' => 'visitor'.$i.'@example.com',
                'subject' => fake()->randomElement(['Accommodation for outstation students', 'Team size for Project Expo', 'Payment receipt not received', 'Can first-year students participate?', 'Bulk registration for our college']),
                'message' => fake()->paragraph(), 'ip_address' => '127.0.0.1',
                'read_at' => $i % 3 === 0 ? null : $at->addHours(5)->min($this->now), 'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }

    /**
     * Team page: staff imported from coordinator accounts plus people without logins.
     */
    private function team(): void
    {
        $order = 0;

        foreach (User::query()->whereHas('coordinator')->with('coordinator')->get() as $user) {
            TeamMember::query()->create([
                'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone,
                'group' => $user->coordinator?->position === CoordinatorPosition::Faculty ? TeamGroup::FacultyAdvisors : TeamGroup::StudentCoordinators,
                'role' => $user->coordinator?->position === CoordinatorPosition::Faculty ? 'Faculty coordinator' : 'Event coordinator',
                'photo' => $this->avatar('notionists', $user->name, 'team/demo-'.$user->id.'.png'),
                'sort_order' => $order++,
            ]);
        }

        foreach ([
            ['Dr. S. Venkatesh', 'Principal', TeamGroup::Patrons],
            ['Dr. P. Anitha', 'Dean, Academics', TeamGroup::Patrons],
            ['Arjun Prakash', 'Secretary, organising committee', TeamGroup::Organising],
            ['Divya Lakshmi', 'Treasurer', TeamGroup::Organising],
            ['Mohammed Irfan', 'Hospitality lead', TeamGroup::Volunteers],
            ['Keerthana S', 'Registration desk', TeamGroup::Volunteers],
            ['Gokul Raj', 'Stage & AV', TeamGroup::Volunteers],
            ['Sanjana V', 'Web & design', TeamGroup::Developers],
        ] as [$name, $role, $group]) {
            TeamMember::query()->create([
                'name' => $name, 'role' => $role, 'group' => $group, 'sort_order' => $order++,
                'photo' => $this->avatar('notionists', $name, 'team/demo-'.Str::slug($name).'.png'),
                'linkedin_url' => $group === TeamGroup::Developers ? 'https://linkedin.com/in/example' : null,
                'github_url' => $group === TeamGroup::Developers ? 'https://github.com/example' : null,
            ]);
        }
    }

    /**
     * @param  Collection<int, Participant>  $participants
     */
    private function communication(User $admin, Collection $participants): void
    {
        $template = EmailTemplate::query()->forceCreate([
            'key' => 'custom-venue-update',
            'name' => 'Venue update',
            'description' => 'Announcement used when an event moves to another hall.',
            'subject' => 'Venue update for {{ event.name }}',
            'body' => '<p>Hi {{ participant.name }},</p><p>Please note that the venue for your event has changed. Check your dashboard for the latest details.</p>',
            'is_system' => false,
            'is_active' => true,
            'updated_by' => $admin->id,
        ]);

        $verified = $participants->filter(fn (Participant $p) => $p->user->email_verified_at !== null)->count();

        foreach ([
            ['Registrations are open!', ['type' => 'all_participants'], 30, $verified - 40],
            ['Paper submission deadline in one week', ['type' => 'registered_for_events', 'events' => ['Paper Presentation']], 12, 22],
            ['Online quiz prelims tonight at 7 PM', ['type' => 'registered_for_events', 'events' => ['Online Quiz Prelims']], 20, 31],
        ] as [$subject, $audience, $daysAgo, $count]) {
            $at = $this->now->subDays($daysAgo)->setTime(18, 0);
            $broadcast = Broadcast::query()->forceCreate([
                'subject' => $subject, 'body' => '<p>Hi {{ participant.name }},</p><p>'.e(fake()->paragraph()).'</p>',
                'audience' => $audience, 'status' => 'sent', 'recipients_count' => $count, 'sent_count' => $count - ($daysAgo === 30 ? 2 : 0),
                'failed_count' => $daysAgo === 30 ? 2 : 0, 'created_by' => $admin->id, 'sent_at' => $at, 'created_at' => $at->subHour(), 'updated_at' => $at,
            ]);

            $recipients = $participants->filter(fn (Participant $p) => $p->user->email_verified_at !== null);

            if (isset($audience['events'])) {
                $eventIds = Event::query()->whereIn('name', $audience['events'])->pluck('id');
                $recipients = $recipients->filter(fn (Participant $p) => RegistrationMember::query()->where('participant_id', $p->id)->whereIn('event_id', $eventIds)->exists());
            }

            $this->seedDeliveryLog($broadcast, $recipients->take(max(1, $count)), $daysAgo === 30 ? 2 : 0, $at);
        }

        Broadcast::query()->forceCreate([
            'email_template_id' => $template->id, 'subject' => 'Final schedule and reporting time', 'body' => '<p>Hi {{ participant.name }},</p><p>Draft — to be sent two days before the symposium.</p>',
            'audience' => ['type' => 'all_participants'], 'status' => 'draft', 'created_by' => $admin->id,
        ]);
    }

    /**
     * A value the demo data always has (seeded just above); fails loudly if it is missing.
     *
     * @template T
     *
     * @param  T|null  $value
     * @return T
     */
    private function required(mixed $value, string $what): mixed
    {
        return $value ?? throw new RuntimeException("Demo data is missing {$what}.");
    }

    private function startOf(Event $event): Carbon
    {
        return $this->required($event->starts_at, 'a start time for '.$event->name);
    }

    /** @var list<string> */
    private const TEAM_NAMES = [
        'Byte Benders', 'Null Pointers', 'Circuit Breakers', 'Code Crusaders', 'Quantum Leap', 'Stack Smashers',
        'Logic Lords', 'Binary Bandits', 'Pixel Pioneers', 'Syntax Squad', 'Bit Masters', 'Data Drifters',
        'Kernel Krew', 'Neural Ninjas', 'Debug Divas', 'Tech Titans', 'Algo Rhythms', 'Infinite Loop',
        'Silicon Sparks', 'Team Overclock', 'The Compilers', 'Cloud Nine', 'Root Access', 'Hex Hackers',
        'Volt Vipers', 'Ohm Sweet Ohm', 'Gradient Descent', 'Ctrl Alt Elite', 'Packet Sniffers', 'Fourier Four',
        'Mech Mavericks', 'Robo Rangers', 'Signal Seekers', 'Cyber Sentinels', 'Open Source Owls', 'Prime Movers',
    ];

    private int $teamNameIndex = 0;

    /**
     * A realistic team name; repeats get a number once the list runs out.
     */
    private function teamName(): string
    {
        $index = $this->teamNameIndex++;
        $name = self::TEAM_NAMES[$index % count(self::TEAM_NAMES)];
        $round = intdiv($index, count(self::TEAM_NAMES));

        return $round === 0 ? $name : $name.' '.($round + 1);
    }

    /**
     * Delivery log rows for a sent demo announcement (a few failures on the first one).
     *
     * @param  Collection<int, Participant>  $audience
     */
    private function seedDeliveryLog(Broadcast $broadcast, Collection $audience, int $failed, CarbonImmutable $at): void
    {
        $rows = $audience->values()->map(fn (Participant $participant, int $i): array => [
            'broadcast_id' => $broadcast->id,
            'user_id' => $participant->user_id,
            'participant_id' => $participant->id,
            'email' => $participant->user->email,
            'name' => $participant->user->name,
            'status' => $i < $failed ? BroadcastRecipient::FAILED : BroadcastRecipient::SENT,
            'error' => $i < $failed ? 'TransportException: Mailbox unavailable (550)' : null,
            'attempts' => 1,
            'sent_at' => $i < $failed ? null : $at->addSeconds($i),
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        foreach ($rows->chunk(200) as $chunk) {
            BroadcastRecipient::query()->insert($chunk->values()->all());
        }

        $broadcast->forceFill([
            'recipients_count' => $rows->count(),
            'sent_count' => $rows->count() - $failed,
            'failed_count' => $failed,
        ])->save();
    }

    /** @var list<string> */
    private array $credits = [];

    /**
     * Download a free-licence image for the demo, falling back to a locally generated one.
     *
     * @param  callable(): string  $fallback
     */
    private function image(string $url, string $path, callable $fallback, ?string $credit = null): string
    {
        try {
            $response = Http::timeout(20)->retry(1, 500)->withUserAgent('SymposiumDemoSeeder')->get($url);
            $body = $response->body();

            if ($response->successful() && @getimagesizefromstring($body) !== false) {
                Storage::disk('public')->put($path, $body);

                if ($credit !== null) {
                    $this->credits[] = $credit;
                }

                return $path;
            }
        } catch (Throwable) {
            // Offline: use the generated fallback below.
        }

        Storage::disk('public')->put($path, $fallback());

        return $path;
    }

    /**
     * Unsplash-licensed photo served by Lorem Picsum, credited to its author.
     */
    private function photo(int $picsumId, string $path, int $width, int $height, int $fallbackSeed): string
    {
        $credit = null;

        try {
            $info = Http::timeout(10)->get("https://picsum.photos/id/{$picsumId}/info");
            $author = $info->json('author');
            $url = $info->json('url');
            $credit = is_string($author) && is_string($url) ? "- {$path}: photo by {$author} ({$url}), Unsplash License" : null;
        } catch (Throwable) {
            // No credit line when offline (the generated image needs none).
        }

        return $this->image("https://picsum.photos/id/{$picsumId}/{$width}/{$height}.jpg", $path, fn () => $this->placeholderImage(['#4f46e5', '#f59e0b'], $fallbackSeed), $credit);
    }

    /**
     * CC0 avatar / shape from DiceBear (https://www.dicebear.com).
     */
    private function avatar(string $style, string $seed, string $path): string
    {
        return $this->image(
            'https://api.dicebear.com/9.x/'.$style.'/png?size=512&seed='.rawurlencode($seed).($style === 'notionists' ? '&backgroundColor=e7e5e4,dbeafe,fde68a,fbcfe8,bbf7d0' : ''),
            $path,
            fn () => $this->placeholderImage(['#111827', '#4f46e5'], crc32($seed) % 50),
            "- {$path}: DiceBear '{$style}' (CC0 1.0)",
        );
    }

    private function writeCredits(): void
    {
        if ($this->credits === []) {
            return;
        }

        Storage::disk('public')->put('demo/CREDITS.md', "# Demo image credits\n\nDownloaded by DemoSeeder. Photos: Unsplash License via Lorem Picsum. Avatars/shapes: DiceBear, CC0 1.0.\n\n".implode("\n", array_unique($this->credits))."\n");
    }

    private function user(string $name, string $email, string $phone, CarbonImmutable $createdAt, bool $verified = true): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'phone' => $phone]);
        $user->forceFill([
            'password' => $this->passwordHash,
            'email_verified_at' => $verified ? $createdAt->addMinutes(fake()->numberBetween(2, 30)) : null,
            'last_login_at' => $verified ? $createdAt->addDays(fake()->numberBetween(0, 10))->min($this->now) : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        return $user;
    }

    /**
     * Abstract JPEG generated locally (no downloads): gradient, shapes and an index number.
     *
     * @param  array{0: string, 1: string}  $palette
     */
    private function placeholderImage(array $palette, int $seed): string
    {
        $w = 1200;
        $h = 800;
        $image = imagecreatetruecolor($w, $h);
        [$r1, $g1, $b1] = $this->rgb($palette[0]);
        [$r2, $g2, $b2] = $this->rgb($palette[1]);

        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            $color = $this->colour($image, (int) ($r1 + ($r2 - $r1) * $t * 0.6), (int) ($g1 + ($g2 - $g1) * $t * 0.6), (int) ($b1 + ($b2 - $b1) * $t * 0.6));
            imageline($image, 0, $y, $w, $y, $color);
        }

        mt_srand($seed);

        for ($i = 0; $i < 6; $i++) {
            $alpha = $this->colour($image, 255, 255, 255, mt_rand(95, 118));
            imagefilledellipse($image, mt_rand(0, $w), mt_rand(0, $h), mt_rand(160, 520), mt_rand(160, 520), $alpha);
        }

        $white = $this->colour($image, 255, 255, 255, 40);
        imagestring($image, 5, 40, $h - 50, sprintf('TECHNOVA / %02d', $seed), $white);

        ob_start();
        imagejpeg($image, null, 82);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    /**
     * Minimal valid single-page PDF so paper downloads work in the demo.
     */
    private function placeholderPdf(string $title): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $title);
        $stream = "BT /F1 18 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}

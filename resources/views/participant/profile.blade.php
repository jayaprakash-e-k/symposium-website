@php use App\Actions\Fortify\ProfileOptions; @endphp
<x-layouts.app :title="__('Profile')">
    <x-page-header :title="__('Profile')" :subtitle="__('Participant ID: :code', ['code' => $participant->code])" />
    <div class="mx-auto grid max-w-5xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('user-profile-information.update') }}" class="card space-y-4 lg:col-span-2">
            @csrf @method('PUT')
            <h2 class="text-lg font-semibold">{{ __('Your details') }}</h2>
            @if (session('status') === 'profile-information-updated')
                <p class="text-sm text-emerald-700">{{ __('Profile saved.') }}</p>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="name" :label="__('Full name')" :value="$user->name" required maxlength="120" bag="updateProfileInformation" />
                <x-input name="email" type="email" :label="__('Email')" :value="$user->email" required maxlength="150" bag="updateProfileInformation" :help="__('Changing your email requires verifying the new address.')" />
                <x-input name="phone" type="tel" :label="__('Mobile number')" :value="$user->phone" required maxlength="10" bag="updateProfileInformation" />
                <x-input name="college" :label="__('College')" :value="$participant->college" required maxlength="200" bag="updateProfileInformation" />
                <x-input name="department" :label="__('Department')" :value="$participant->department" required maxlength="150" bag="updateProfileInformation" />
                <x-select name="degree" :label="__('Degree')" :value="$participant->degree" required :options="array_combine(ProfileOptions::DEGREES, ProfileOptions::DEGREES)" bag="updateProfileInformation" />
                <x-select name="year_of_study" :label="__('Year of study')" :value="$participant->year_of_study" required :options="array_combine(ProfileOptions::YEARS, ProfileOptions::YEARS)" bag="updateProfileInformation" />
                <x-input name="college_roll_no" :label="__('College roll number')" :value="$participant->college_roll_no" maxlength="50" bag="updateProfileInformation" />
            </div>
            <button type="submit" class="btn-primary">{{ __('Save') }}</button>
        </form>

        <form method="POST" action="{{ route('user-password.update') }}" class="card space-y-4">
            @csrf @method('PUT')
            <h2 class="text-lg font-semibold">{{ __('Change password') }}</h2>
            @if (session('status') === 'password-updated')
                <p class="text-sm text-emerald-700">{{ __('Password changed.') }}</p>
            @endif
            <x-input name="current_password" type="password" :label="__('Current password')" required autocomplete="current-password" bag="updatePassword" />
            <x-input name="password" type="password" :label="__('New password')" required autocomplete="new-password" bag="updatePassword" />
            <x-input name="password_confirmation" type="password" :label="__('Confirm new password')" required autocomplete="new-password" bag="updatePassword" />
            <button type="submit" class="btn-primary">{{ __('Update password') }}</button>
        </form>
    </div>
</x-layouts.app>

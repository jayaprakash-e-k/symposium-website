<?php

use App\Http\Controllers\CertificateArchiveController;
use App\Http\Controllers\CertificateDownloadController;
use App\Http\Controllers\CertificatePresetImageController;
use App\Http\Controllers\CertificateTemplatePreviewController;
use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\CheckInLinkController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\OfflineController;
use App\Http\Controllers\OnspotRegistrationController;
use App\Http\Controllers\Participant\CertificateController;
use App\Http\Controllers\Participant\DashboardController;
use App\Http\Controllers\Participant\FeedbackController;
use App\Http\Controllers\Participant\PaperSubmissionController;
use App\Http\Controllers\Participant\PassCardController;
use App\Http\Controllers\Participant\PassController;
use App\Http\Controllers\Participant\PaymentController;
use App\Http\Controllers\Participant\ProfileController;
use App\Http\Controllers\Participant\RegistrationController;
use App\Http\Controllers\Participant\TeamMemberController;
use App\Http\Controllers\PosterController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ServiceWorkerController;
use App\Http\Controllers\SignatureImageController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\VerifyEmailController;
use Illuminate\Support\Facades\Route;

// Installable participant app (manifest, service worker covering the app's base path, offline page).
Route::get('/manifest.webmanifest', ManifestController::class)->name('pwa.manifest');
Route::get('/sw.js', ServiceWorkerController::class)->name('pwa.sw');
Route::get('/offline', OfflineController::class)->name('offline');

// Uptime monitoring (works before setup; details only with the token or the 'system.health' permission).
Route::get('/health', HealthController::class)->middleware('throttle:health')->name('health');

// Public site (shows a coming-soon page until the setup wizard is completed)
Route::middleware('site.ready')->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::get('/gallery', GalleryController::class)->name('gallery');
    Route::get('/team', TeamController::class)->name('team');
    Route::get('/poster', PosterController::class)->middleware('throttle:poster')->name('poster');
    Route::get('/contact', [ContactController::class, 'create'])->name('contact');
    Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

    Route::get('/departments/{department}', DepartmentController::class)->name('departments.show');
    // Public certificate verification (QR on every certificate)
    Route::middleware('throttle:30,1')->group(function (): void {
        Route::get('/certificates/verify', [CertificateVerificationController::class, 'index'])->name('certificates.verify.form');
        Route::get('/certificates/verify/{code}', [CertificateVerificationController::class, 'show'])->name('certificates.verify');
    });

    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

    // On-spot self-registration (venue QR, optionally for one event: ?event=slug)
    Route::get('/on-spot', [OnspotRegistrationController::class, 'create'])->name('onspot.create');
    Route::post('/on-spot', [OnspotRegistrationController::class, 'store'])->middleware('throttle:register')->name('onspot.store');
});

// Signed link encoded in the participant-pass QR; opens the check-in screen for staff.
Route::get('/check-in/{participant:code}', CheckInLinkController::class)->middleware(['auth', 'signed'])->name('checkin.link');

// Certificate PDFs for their recipient or for staff who manage the event (policy-checked).
Route::middleware(['auth', 'throttle:60,1'])->group(function (): void {
    Route::get('/certificates/{certificate:code}/download', CertificateDownloadController::class)->name('certificates.download');
    // A ZIP renders up to 500 PDFs: keep it to a few per minute.
    Route::get('/certificates/events/{event:id}/archive', CertificateArchiveController::class)->middleware('throttle:certificate-archive')->name('certificates.archive');
    Route::get('/certificates/templates/{template}/preview', CertificateTemplatePreviewController::class)->name('certificates.templates.preview');
    Route::get('/certificates/designs/{preset}/thumbnail', CertificatePresetImageController::class)->name('certificates.presets.thumbnail');
    Route::get('/signatures/{signatory}/image', SignatureImageController::class)->withTrashed()->name('signatures.image');
});

// Razorpay server-to-server webhook (CSRF-exempt, signature verified)
Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->middleware('throttle:webhooks')->name('webhooks.razorpay');

// E-mail verification with a one-time code
Route::middleware('auth')->group(function (): void {
    Route::get('/verify-email', [VerifyEmailController::class, 'show'])->name('verification.notice');
    Route::post('/verify-email', [VerifyEmailController::class, 'verify'])->middleware('throttle:otp-verify')->name('verification.verify');
    Route::post('/verify-email/resend', [VerifyEmailController::class, 'resend'])->middleware('throttle:otp-resend')->name('verification.resend');
});

// Profile is reachable before verification so a mistyped e-mail can be corrected.
Route::get('/profile', [ProfileController::class, 'edit'])->middleware(['auth', 'participant'])->name('profile.edit');

// Participant area
Route::middleware(['auth', 'participant', 'verified.otp'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/pass', PassController::class)->middleware('throttle:pass')->name('pass.download');
    Route::get('/pass/card', PassCardController::class)->name('pass.card');
    Route::get('/certificates', [CertificateController::class, 'index'])->name('participant.certificates');

    Route::middleware('throttle:participant-actions')->group(function (): void {
        Route::get('/my-events', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::post('/events/{event}/register', [RegistrationController::class, 'store'])->name('events.register');
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
        Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.destroy');
        Route::post('/registrations/{registration}/members', [TeamMemberController::class, 'store'])->name('registrations.members.store');
        Route::delete('/registrations/{registration}/members/{member}', [TeamMemberController::class, 'destroy'])->name('registrations.members.destroy');

        Route::get('/registrations/{registration}/paper', [PaperSubmissionController::class, 'edit'])->name('papers.edit');
        Route::put('/registrations/{registration}/paper', [PaperSubmissionController::class, 'update'])->name('papers.update');
        Route::get('/papers/{paper}/download', [PaperSubmissionController::class, 'download'])->name('papers.download');
        Route::get('/papers/{paper}/selection-letter', [PaperSubmissionController::class, 'selectionLetter'])->name('papers.selection-letter');

        Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback.index');
        Route::post('/feedback/{event}', [FeedbackController::class, 'store'])->name('feedback.store');
    });

    Route::middleware('throttle:payments')->group(function (): void {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/registration-fee', [PaymentController::class, 'registrationFee'])->name('payments.registration-fee');
        Route::post('/registrations/{registration}/pay', [PaymentController::class, 'eventFee'])->name('payments.event-fee');
        Route::get('/payments/{payment}/checkout', [PaymentController::class, 'checkout'])->name('payments.checkout');
        Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::post('/payments/callback', [PaymentController::class, 'callback'])->name('payments.callback');
    });
});

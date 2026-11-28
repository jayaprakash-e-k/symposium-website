<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactAcknowledgementMail;
use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use App\Settings\ContactSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('contact');
    }

    public function store(ContactRequest $request, ContactSettings $contact): RedirectResponse
    {
        $message = ContactMessage::query()->create([
            ...$request->safe()->only(['name', 'email', 'subject', 'message']),
            'ip_address' => $request->ip(),
        ]);

        try {
            if ($contact->email) {
                Mail::to($contact->email)->send(new ContactMessageMail($message));
            }

            Mail::to($message->email, $message->name)->send(new ContactAcknowledgementMail($message));
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route('contact')->with('status', __('Thank you! Your message has been sent. We will get back to you soon.'));
    }
}

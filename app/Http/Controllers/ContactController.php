<?php

namespace App\Http\Controllers;

use App\Mail\ContactInquiryMail;
use App\Models\Article;
use App\Rules\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class ContactController extends Controller
{
    private const SUPPORT_EMAIL = 'baliscenic1@gmail.com';

    private const SUPPORT_PHONE = '+62 881 0811 11791';

    private const SUBJECTS = ['general', 'booking', 'payment', 'destination', 'other'];

    public function index(Request $request)
    {
        $requestedSubject = $request->query('subject');
        $formSubject = is_string($requestedSubject) && in_array($requestedSubject, self::SUBJECTS, true)
            ? $requestedSubject
            : '';

        return view('contact', [
            'supportEmail' => self::SUPPORT_EMAIL,
            'supportPhone' => self::SUPPORT_PHONE,
            'formSubject' => $formSubject,
            'contactArticles' => Article::published()
                ->orderByDesc('is_important')
                ->latest('published_at')
                ->take(3)
                ->get(),
        ]);
    }

    public function submit(Request $request)
    {
        $inquiry = $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'telepon' => ['bail', 'nullable', Rule::requiredIf($request->input('telepon') !== null), new PhoneNumber],
            'subjek' => 'nullable|string|in:' . implode(',', self::SUBJECTS),
            'booking_ref' => 'nullable|string|max:40',
            'pesan' => 'required|string|max:3000',
            'persetujuan' => 'accepted',
        ], ['telepon.required' => __('app.phone_invalid')]);

        try {
            if (config('mail.default') === 'log') {
                throw new \RuntimeException('The configured mailer only logs messages.');
            }

            Mail::to(self::SUPPORT_EMAIL)->send(new ContactInquiryMail($inquiry));
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('contact')
                ->withInput()
                ->with('error', __('app.contact_error'));
        }

        return redirect()->route('contact')
            ->with('success', __('app.contact_success'));
    }
}

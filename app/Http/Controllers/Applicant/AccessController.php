<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Mail\ApplicantAccessMail;
use App\Models\Applicant;
use App\Models\ApplicantAccessToken;
use App\Models\CollegeApplication;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccessController extends Controller
{
    public function create(): View
    {
        return view('applicant.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:254']);
        $email = Str::lower(trim($data['email']));
        $token = Str::random(64);
        ApplicantAccessToken::where('email', $email)->whereNull('used_at')->update(['used_at' => now()]);
        ApplicantAccessToken::create(['email' => $email, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(30)]);
        $url = URL::temporarySignedRoute('applicant.access', now()->addMinutes(30), ['token' => $token]);
        Mail::to($email)->send(new ApplicantAccessMail($url));
        $response = back()->with('success', 'A sign-in link has been requested. Check your inbox; links expire after 30 minutes.');
        if (app()->environment('local') && config('college.demo') && config('mail.default') === 'log') {
            $response->with('preview_access_url', $url);
        }

        return $response;
    }

    public function verify(string $token): View
    {
        $challenge = $this->challenge($token);

        return view('applicant.verify', ['email' => $challenge->email]);
    }

    public function consume(Request $request, string $token): RedirectResponse
    {
        $applicant = DB::transaction(function () use ($token): Applicant {
            $challenge = $this->challenge($token, true);
            $challenge->used_at = now();
            $challenge->save();
            $applicant = Applicant::firstOrCreate(['email' => $challenge->email], ['email_verified_at' => now()]);
            CollegeApplication::whereNull('applicant_id')->whereRaw('LOWER(email) = ?', [$applicant->email])->update(['applicant_id' => $applicant->id]);

            return $applicant;
        });
        Auth::guard('applicant')->login($applicant);
        $request->session()->regenerate();

        return redirect()->route('applicant.dashboard');
    }

    private function challenge(string $token, bool $lock = false): ApplicantAccessToken
    {
        $query = ApplicantAccessToken::where('token_hash', hash('sha256', $token))->whereNull('used_at')->where('expires_at', '>', now());
        if ($lock) {
            $query->lockForUpdate();
        }

        $challenge = $query->first();
        if (! $challenge) {
            throw new HttpResponseException(redirect()->route('applicant.login')->withErrors(['email' => 'This sign-in link has expired or has already been used. Please request a new one.']));
        }

        return $challenge;
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('applicant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('applicant.login');
    }
}

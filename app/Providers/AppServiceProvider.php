<?php

namespace App\Providers;

use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->is_active && in_array($user->role, User::ROLES, true));
        Gate::define('manage-staff', fn (User $user): bool => $user->is_active && $user->role === 'owner');
        Gate::define('manage-courses', fn (User $user): bool => $user->is_active && in_array($user->role, ['owner', 'editor'], true));
        Gate::define('manage-admissions', fn (User $user): bool => $user->is_active && in_array($user->role, ['owner', 'admissions'], true));
        Gate::define('manage-finance', fn (User $user): bool => $user->is_active && $user->role === 'owner');
        Gate::define('manage-content', fn (User $user): bool => $user->is_active && in_array($user->role, ['owner', 'editor'], true));
        ResetPassword::createUrlUsing(fn (User $user, string $token): string => route('admin.password.reset', ['token' => $token, 'email' => $user->email]));
        RateLimiter::for('applicant-access', fn (Request $request): array => [Limit::perMinute(3)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()), Limit::perMinute(15)->by($request->ip())]);
        RateLimiter::for('staff-login', fn (Request $request): array => [Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()), Limit::perMinute(30)->by($request->ip())]);
        View::composer(['home', 'about', 'contact', 'testimonials', 'components.layout', 'components.faq-list', 'components.testimonials'], function (\Illuminate\View\View $view): void {
            $content = SiteContent::where('key', 'website')->first()?->payload ?? [];
            foreach (['contact_email', 'contact_phone'] as $key) {
                $content[$key] = ($content[$key] ?? null) ?: config('college.'.$key);
            }
            $testimonials = array_values(array_filter($content['testimonials'] ?? [], fn (array $entry): bool => ! empty($entry['quote']) && ! empty($entry['verified'])));
            $examples = empty($testimonials) && config('college.demo');
            $view->with('siteContent', $content);
            $view->with('testimonialEntries', $examples ? config('college.sample_testimonials') : $testimonials);
            $view->with('testimonialExamples', $examples);
        });
    }
}

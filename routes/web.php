<?php

use App\Http\Controllers\Admin\AdmissionsSettingsController;
use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\ApplicationMessageController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\FeeDiscountController;
use App\Http\Controllers\Admin\FeePaymentController;
use App\Http\Controllers\Admin\FeeRefundController;
use App\Http\Controllers\Admin\IntakeController;
use App\Http\Controllers\Admin\PasswordRecoveryController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Applicant\AccessController;
use App\Http\Controllers\ApplicationDocumentController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\FeeStatementController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Middleware\ProtectAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
Route::get('/admissions', [InquiryController::class, 'create'])->name('admissions.create');
Route::post('/admissions', [InquiryController::class, 'store'])->middleware('throttle:5,1')->name('admissions.store');
Route::view('/about', 'about')->name('about');
Route::view('/contact', 'contact')->name('contact');
Route::view('/testimonials', 'testimonials')->name('testimonials');
Route::view('/privacy', 'privacy')->name('privacy');

Route::view('/faqs', 'faqs')->name('faqs');

Route::get('/campaigns/{campaign}', CampaignController::class)->name('campaigns.show');
Route::prefix('admin')->name('admin.')->middleware(ProtectAdmin::class)->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->middleware('throttle:staff-login')->name('login.store');
    });
    Route::middleware(['auth', 'auth.session', 'can:access-admin'])->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('account', [AuthController::class, 'edit'])->name('account.edit');
        Route::put('account', [AuthController::class, 'update'])->middleware('throttle:5,1')->name('account.update');
        Route::middleware('can:manage-courses')->group(function (): void {
            Route::get('courses/{course}/preview', [App\Http\Controllers\Admin\CourseController::class, 'preview'])->name('courses.preview');
            Route::resource('courses', App\Http\Controllers\Admin\CourseController::class)->except(['show', 'destroy']);
        });
        Route::middleware('can:manage-admissions')->group(function (): void {
            Route::resource('intakes', IntakeController::class)->except(['show', 'destroy']);
            Route::resource('inquiries', App\Http\Controllers\Admin\InquiryController::class)->only(['index', 'show', 'update']);
            Route::resource('applications', ApplicationController::class)->only(['index', 'create', 'store', 'show', 'update']);
        });
        Route::middleware('can:manage-content')->group(function (): void {
            Route::get('content', [ContentController::class, 'edit'])->name('content.edit');
            Route::put('content', [ContentController::class, 'update'])->name('content.update');
            Route::get('campaigns/{campaign}/preview', [App\Http\Controllers\Admin\CampaignController::class, 'preview'])->name('campaigns.preview');
            Route::resource('campaigns', App\Http\Controllers\Admin\CampaignController::class)->except(['show', 'destroy']);
        });
        Route::middleware('can:manage-staff')->group(function (): void {
            Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
            Route::post('staff', [StaffController::class, 'store'])->middleware('throttle:10,1')->name('staff.store');
            Route::patch('staff/{user}', [StaffController::class, 'update'])->name('staff.update');
        });
    });
});

Route::middleware(ProtectAdmin::class)->group(function (): void {
    Route::get('/apply', [App\Http\Controllers\Applicant\ApplicationController::class, 'create'])->name('applications.create');
    Route::post('/apply', [App\Http\Controllers\Applicant\ApplicationController::class, 'store'])->middleware('throttle:5,1')->name('applications.store');
    Route::prefix('applicant')->name('applicant.')->group(function (): void {
        Route::get('sign-in', [AccessController::class, 'create'])->name('login');
        Route::post('sign-in', [AccessController::class, 'store'])->middleware('throttle:applicant-access')->name('login.store');
        Route::get('access/{token}', [AccessController::class, 'verify'])->middleware(['signed', 'throttle:20,1'])->name('access');
        Route::post('access/{token}', [AccessController::class, 'consume'])->middleware(['signed', 'throttle:20,1'])->name('access.consume');
        Route::middleware('auth:applicant')->group(function (): void {
            Route::get('/', [App\Http\Controllers\Applicant\ApplicationController::class, 'index'])->name('dashboard');
            Route::get('applications/{application:reference}', [App\Http\Controllers\Applicant\ApplicationController::class, 'show'])->name('applications.show');
            Route::post('applications/{application:reference}/accept', [App\Http\Controllers\Applicant\ApplicationController::class, 'accept'])->name('applications.accept');
            Route::post('applications/{application:reference}/documents', [ApplicationDocumentController::class, 'upload'])->middleware('throttle:10,1')->name('documents.upload');
            Route::get('documents/{document}', [ApplicationDocumentController::class, 'download'])->name('documents.download');
            Route::get('receipts/{payment}', [FeePaymentController::class, 'receipt'])->name('receipts.show');
            Route::post('sign-out', [AccessController::class, 'destroy'])->name('logout');
        });
    });
});
Route::prefix('admin')->name('admin.')->middleware(ProtectAdmin::class)->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('forgot-password', [PasswordRecoveryController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [PasswordRecoveryController::class, 'store'])->middleware('throttle:applicant-access')->name('password.email');
        Route::get('reset-password/{token}', [PasswordRecoveryController::class, 'edit'])->name('password.reset');
        Route::post('reset-password', [PasswordRecoveryController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
    });
    Route::middleware(['auth', 'auth.session', 'can:access-admin', 'can:manage-admissions'])->group(function (): void {
        Route::get('messages', [ApplicationMessageController::class, 'index'])->name('messages.index');
        Route::get('exports', ExportController::class)->middleware('throttle:10,1')->name('exports');
        Route::get('enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
        Route::get('enrollments/{enrollment}', [EnrollmentController::class, 'show'])->name('enrollments.show');
        Route::post('applications/{application}/enroll', [EnrollmentController::class, 'store'])->name('enrollments.store');
        Route::post('applications/{application}/messages', [ApplicationMessageController::class, 'store'])->middleware('throttle:10,1')->name('messages.store');
        Route::post('messages/{message}/retry', [ApplicationMessageController::class, 'retry'])->middleware('throttle:10,1')->name('messages.retry');
        Route::post('applications/{application}/documents/request', [ApplicationDocumentController::class, 'request'])->name('documents.request');
        Route::get('documents/{document}', [ApplicationDocumentController::class, 'download'])->name('documents.download');
        Route::put('documents/{document}', [ApplicationDocumentController::class, 'review'])->name('documents.review');
        Route::get('receipts/{payment}', [FeePaymentController::class, 'receipt'])->name('receipts.show');
        Route::post('enrollments/{enrollment}/payments', [FeePaymentController::class, 'store'])->middleware('can:manage-finance')->name('payments.store');
        Route::post('payments/{payment}/void', [FeePaymentController::class, 'void'])->middleware('can:manage-finance')->name('payments.void');
    });
});

Route::prefix('admin')->name('admin.')->middleware([ProtectAdmin::class, 'auth', 'auth.session', 'can:access-admin', 'can:manage-staff'])->group(function (): void {
    Route::get('admissions-settings', [AdmissionsSettingsController::class, 'edit'])->name('admissions-settings.edit');
    Route::put('admissions-settings', [AdmissionsSettingsController::class, 'update'])->name('admissions-settings.update');
});

Route::prefix('admin')->name('admin.')->middleware([ProtectAdmin::class, 'auth', 'auth.session', 'can:access-admin', 'can:manage-admissions'])->group(function (): void {
    Route::get('enrollments/{enrollment}/statement', FeeStatementController::class)->name('statements.show');
    Route::get('refunds/{refund}/receipt', [FeeRefundController::class, 'receipt'])->name('refunds.receipt');
    Route::middleware('can:manage-finance')->group(function (): void {
        Route::post('enrollments/{enrollment}/discounts', [FeeDiscountController::class, 'store'])->name('discounts.store');
        Route::post('discounts/{discount}/void', [FeeDiscountController::class, 'void'])->name('discounts.void');
        Route::post('payments/{payment}/refunds', [FeeRefundController::class, 'store'])->name('refunds.store');
        Route::post('refunds/{refund}/void', [FeeRefundController::class, 'void'])->name('refunds.void');
    });
});
Route::prefix('applicant')->name('applicant.')->middleware([ProtectAdmin::class, 'auth:applicant'])->group(function (): void {
    Route::get('enrollments/{enrollment}/statement', FeeStatementController::class)->name('statements.show');
    Route::get('refunds/{refund}/receipt', [FeeRefundController::class, 'receipt'])->name('refunds.receipt');
});

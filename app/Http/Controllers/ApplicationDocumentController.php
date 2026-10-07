<?php

namespace App\Http\Controllers;

use App\Actions\Admissions\SendApplicationMessage;
use App\Actions\Admissions\StoreApplicationDocument;
use App\Models\AdminActivity;
use App\Models\ApplicationDocument;
use App\Models\CollegeApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationDocumentController extends Controller
{
    public function download(ApplicationDocument $document): StreamedResponse
    {
        $staff = Auth::guard('web')->user();
        $owns = Auth::guard('applicant')->check() && $document->application->applicant_id === Auth::guard('applicant')->id();
        abort_unless($owns || $staff?->can('manage-admissions'), 404);
        abort_unless($document->path && Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function upload(Request $request, CollegeApplication $application, StoreApplicationDocument $storeDocument): RedirectResponse
    {
        abort_unless($application->applicant_id === $request->user('applicant')->id, 404);
        $data = $request->validate(['document_id' => ['nullable', 'integer', Rule::exists('application_documents', 'id')->where('college_application_id', $application->id)], 'label' => 'required_without:document_id|nullable|string|max:120', 'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:5120']);
        DB::transaction(function () use ($application, $data, $request, $storeDocument): void {
            $application = CollegeApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if (in_array($application->status, ['declined', 'withdrawn'], true)) {
                throw ValidationException::withMessages(['file' => 'This application is closed.']);
            }
            if (empty($data['document_id']) && $application->documents()->count() >= 10) {
                throw ValidationException::withMessages(['file' => 'The document limit has been reached. Contact admissions.']);
            }
            $document = ! empty($data['document_id']) ? $application->documents()->findOrFail($data['document_id']) : $application->documents()->create(['label' => $data['label']]);
            if ($document->status === 'approved') {
                throw ValidationException::withMessages(['file' => 'Approved documents cannot be replaced.']);
            }
            $storeDocument->handle($document, $request->file('file'));
        });

        return back()->with('success', 'Document uploaded for admissions to review.');
    }

    public function request(Request $request, CollegeApplication $application, SendApplicationMessage $sendMessage): RedirectResponse
    {
        $data = $request->validate(['label' => 'required|string|max:120', 'instructions' => 'required|string|max:2000', 'is_required' => 'nullable|boolean']);
        DB::transaction(function () use ($application, $request, $data, $sendMessage): void {
            $application = CollegeApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->documents()->count() >= 10) {
                throw ValidationException::withMessages(['label' => 'This application already has 10 document slots.']);
            }
            $application->documents()->create([...$data, 'is_required' => $request->boolean('is_required'), 'requested_by' => $request->user()->id]);
            $sendMessage->handle($application, 'Document requested — '.$application->reference, 'Please upload: '.$data['label']."\n\n".$data['instructions']."\n\nUse your applicant portal to upload the document securely.", 'document_request', $request->user());
            AdminActivity::record($request->user(), $application, 'Requested application document');
        });

        return back()->with('success', 'Document requested. A message has been queued for the applicant.');
    }

    public function review(Request $request, ApplicationDocument $document): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])], 'review_note' => 'required_if:status,rejected|nullable|string|max:2000']);
        abort_unless($document->path, 422);
        DB::transaction(function () use ($request, $document, $data): void {
            $document->status = $data['status'];
            $document->review_note = $data['review_note'] ?? null;
            $document->save();
            AdminActivity::record($request->user(), $document->application, 'Reviewed application document');
        });

        return back()->with('success', 'Document review saved.');
    }
}

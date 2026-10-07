<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\CollegeApplication;
use App\Models\Enrollment;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $data = $request->validate(['type' => ['required', Rule::in(['inquiries', 'applications', 'enrollments'])]]);
        $type = $data['type'];
        AdminActivity::record($request->user(), $request->user(), 'Exported '.$type);

        return response()->streamDownload(function () use ($type): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            $headers = match ($type) {
                'inquiries' => ['ID', 'Name', 'Email', 'Phone', 'Course', 'Status', 'Follow up'],
                'applications' => ['Reference', 'Name', 'Email', 'Phone', 'Course', 'Intake', 'Status'],
                'enrollments' => ['Student number', 'Name', 'Email', 'Course', 'Intake', 'Status', 'Original fee KSh', 'Discounts KSh', 'Revised fee KSh', 'Received KSh', 'Refunded KSh', 'Net paid KSh', 'Balance KSh', 'Credit KSh'],
            };
            fputcsv($stream, $headers, ',', '"', '');
            $query = match ($type) {
                'inquiries' => Inquiry::with('course'),
                'applications' => CollegeApplication::with('intake.course'),
                'enrollments' => Enrollment::with('application.intake.course')->withFeeTotals(),
            };
            foreach ($query->lazyById(200) as $record) {
                $fees = $type === 'enrollments' ? $record->financialSummary() : [];
                $row = match ($type) {
                    'inquiries' => [$record->id, $record->name, $record->email, $record->phone, $record->course->title, $record->status, $record->follow_up_on?->toDateString()],
                    'applications' => [$record->reference ?? 'APP-'.$record->id, $record->name, $record->email, $record->phone, $record->intake->course->title, $record->intake->name, $record->status],
                    'enrollments' => [$record->student_number, $record->application->name, $record->application->email, $record->application->intake->course->title, $record->application->intake->name, $record->status, $fees['fee'], $fees['discounts'], $fees['payable'], $fees['received'], $fees['refunded'], $fees['net_paid'], $fees['balance'], $fees['credit']],
                };
                $safe = array_map(fn ($value) => preg_match('/^[\s]*[=+\-@]/u', (string) $value) ? "'".$value : $value, $row);
                fputcsv($stream, $safe, ',', '"', '');
            }
            fclose($stream);
        }, $type.'-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}

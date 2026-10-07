<?php

namespace App\Actions\Admissions;

use App\Models\ApplicationDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class StoreApplicationDocument
{
    public function handle(ApplicationDocument $document, UploadedFile $file): void
    {
        $path = $file->store('application-documents', 'local');
        if (! $path) {
            throw new RuntimeException('Could not store document. Please try again.');
        }
        $previous = $document->path;
        try {
            $document->path = $path;
            $document->original_name = Str::limit(basename(preg_replace('/[\x00-\x1F\x7F]/', '', str_replace('\\', '/', $file->getClientOriginalName()))), 170, '');
            $document->mime = $file->getMimeType();
            $document->size = $file->getSize();
            $document->status = 'uploaded';
            $document->review_note = null;
            $document->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($previous) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
        }
    }
}

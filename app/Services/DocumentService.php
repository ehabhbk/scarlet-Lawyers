<?php

namespace App\Services;

use App\Models\CaseDocument;
use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DocumentService
{
    private const ALLOWED_MIMES = [
        'application/pdf', 'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain', 'text/csv', 'image/jpeg', 'image/png', 'image/webp',
    ];

    public function __construct(
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
    ) {}

    public function upload(UploadedFile $file, array $data, ?Document $previousVersion = null): Document
    {
        if (! in_array($file->getMimeType(), self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages(['file' => 'نوع الملف غير مسموح. المسموح: PDF، Word، Excel، صور، نص.']);
        }
        if ($file->getSize() > 25 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => 'الحد الأقصى لحجم الملف 25 ميجابايت.']);
        }

        // Private disk: storage/app/private — never exposed via public/
        $path = $file->store('documents/' . now()->format('Y/m'), 'private');

        $version = $previousVersion ? $previousVersion->version + 1 : 1;
        $document = Document::create([
            'code' => $this->codes->next('DOC'),
            'title' => $data['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'category' => $data['category'] ?? 'other',
            'document_type' => $data['document_type'] ?? null,
            'description' => $data['description'] ?? null,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'version' => $version,
            'parent_document_id' => $previousVersion?->id,
            'case_id' => $data['case_id'] ?? null,
            'client_id' => $data['client_id'] ?? null,
            'uploaded_by' => auth()->id(),
        ]);

        if ($document->case_id) {
            CaseDocument::firstOrCreate([
                'case_id' => $document->case_id,
                'document_id' => $document->id,
            ], [
                'category' => $data['category'] ?? null,
                'created_by' => auth()->id(),
            ]);
        }

        $this->audit->log('document.uploaded', $document, null, $document->only(['code', 'title', 'category', 'version', 'case_id']));

        return $document->load(['case', 'client', 'uploader']);
    }

    public function stream(Document $document): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->audit->log('document.downloaded', $document);

        return Storage::disk('private')->response(
            $document->file_path,
            $document->original_name,
            ['Content-Type' => $document->mime_type ?? 'application/octet-stream']
        );
    }

    public function delete(Document $document): void
    {
        $this->audit->log('document.deleted', $document, $document->toArray(), null);
        Storage::disk('private')->delete($document->file_path);
        $document->delete();
    }
}

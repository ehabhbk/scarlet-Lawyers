<?php

namespace App\Http\Controllers\Api;

use App\Models\Document;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DocumentController extends ResourceController
{
    protected string $resource = 'documents';

    public function __construct(private readonly DocumentService $documents)
    {
        parent::__construct(
            app(\App\Services\AccessService::class),
            app(\App\Services\AuditService::class),
            app(\App\Services\CodeGenerator::class),
            app(\App\Services\AccountingService::class),
            app(\App\Services\CaseService::class),
            app(\App\Services\HearingService::class),
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAction('create');
        $data = $request->validate([
            'file' => ['required', 'file', 'max:25600'],
            'title' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'document_type' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'case_id' => ['nullable', 'exists:cases,id'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'parent_document_id' => ['nullable', 'exists:documents,id'],
        ]);

        if (! empty($data['case_id'])) {
            $case = \App\Models\LegalCase::findOrFail($data['case_id']);
            abort_unless($this->access->canViewCase(auth()->user(), $case), 403);
        }

        $previous = ! empty($data['parent_document_id']) ? Document::findOrFail($data['parent_document_id']) : null;
        $document = $this->documents->upload($data['file'], $data, $previous);

        return response()->json(['message' => 'تم رفع المستند بنجاح.', 'data' => $document], 201);
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorizeAction('update');
        $document = Document::findOrFail((int) $request->route('id'));
        abort_unless(auth()->user()->can('update', $document), 403);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_archived' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'max:25600'],
        ]);

        if (! empty($data['file'])) {
            $newVersion = $this->documents->upload($data['file'], [
                'title' => $data['title'] ?? $document->title,
                'category' => $data['category'] ?? $document->category,
                'description' => $data['description'] ?? $document->description,
                'case_id' => $document->case_id,
                'client_id' => $document->client_id,
            ], $document);

            return response()->json(['message' => 'تم حفظ إصدار جديد من المستند.', 'data' => $newVersion]);
        }

        unset($data['file']);
        $document->update($data);
        $this->audit->log('document.updated', $document, null, $data);

        return response()->json(['message' => 'تم تحديث بيانات المستند.', 'data' => $document->load(['case', 'client', 'uploader'])]);
    }

    public function download(int $id): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorizeAction('view');
        $document = Document::findOrFail($id);
        abort_unless(auth()->user()->can('download', $document), 403, 'لا تملك صلاحية تنزيل هذا المستند.');

        return $this->documents->stream($document);
    }
}

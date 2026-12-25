<?php

namespace Tests\Feature;

use App\Models\CaseSession;
use App\Models\Client;
use App\Models\Document;
use App\Models\Lawyer;
use App\Models\Receipt;
use App\Services\Finance\ReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LegalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;
    private Lawyer $lawyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBaseline();
        $this->actingAsRole('office-manager');
        $this->client = Client::create(['name' => 'شركة اختبار', 'code' => 'CLI-W1', 'type' => 'company']);
        $user = \App\Models\User::factory()->create(['status' => 'active']);
        $this->lawyer = Lawyer::create([
            'user_id' => $user->id, 'employee_code' => 'EMP-W1', 'full_name' => 'محامي اختبار',
            'salary' => 6000, 'commission_rate' => 10, 'employment_status' => 'active',
        ]);
    }

    public function test_case_requires_client_and_lawyer_and_has_unique_code(): void
    {
        $this->apiPost('/api/v1/cases', ['title' => 'بدون موكل'])->assertStatus(422)
            ->assertJsonValidationErrors(['client_id', 'lawyer_id']);

        $payload = [
            'title' => 'دعوى اختبار',
            'client_id' => $this->client->id,
            'lawyer_id' => $this->lawyer->id,
            'agreed_fee' => 12000,
        ];
        $created = $this->apiPost('/api/v1/cases', $payload)->assertCreated();
        $caseId = $created->json('data.id');
        $this->assertMatchesRegularExpression('/^CASE-\d{4}-\d{4}$/', $created->json('data.code'));

        $this->apiPost('/api/v1/cases', $payload + ['code' => $created->json('data.code')])
            ->assertStatus(422)->assertJsonValidationErrors(['code']);

        $this->assertDatabaseHas('case_lawyers', [
            'case_id' => $caseId,
            'lawyer_id' => $this->lawyer->id,
        ]);
    }

    public function test_hearing_requires_case_and_suggested_date_is_not_auto_confirmed(): void
    {
        $this->apiPost('/api/v1/hearings', ['hearing_date' => now()->addDays(3)->toDateString()])
            ->assertStatus(422)->assertJsonValidationErrors(['case_id']);

        $case = \App\Models\LegalCase::create([
            'code' => 'CASE-W-0001', 'title' => 'قضية اختبار',
            'client_id' => $this->client->id, 'lawyer_id' => $this->lawyer->id,
        ]);

        $this->apiPost('/api/v1/hearings', [
            'case_id' => $case->id,
            'hearing_date' => now()->addDays(5)->toDateString(),
        ])->assertCreated();

        $postpone = $this->apiPost('/api/v1/hearings/1/postpone', [
            'postpone_reason' => 'طلب تأجيل',
            'next_hearing_date' => now()->addDays(20)->toDateString(),
        ])->assertOk();

        $this->assertSame('postponed', $postpone->json('data.status'));
        $this->assertTrue((bool) $postpone->json('data.postponed'));
        $this->assertSame(1, CaseSession::count());
        $this->assertDatabaseHas('case_sessions', [
            'id' => $postpone->json('data.id'),
            'status' => 'postponed',
            'next_hearing_date' => now()->addDays(20)->toDateString(),
        ]);
    }

    public function test_case_with_financial_document_cannot_be_hard_deleted(): void
    {
        $case = \App\Models\LegalCase::create([
            'code' => 'CASE-W-0002', 'title' => 'قضية مالية',
            'client_id' => $this->client->id, 'lawyer_id' => $this->lawyer->id,
        ]);

        app(ReceiptService::class)->create([
            'client_id' => $this->client->id,
            'case_id' => $case->id,
            'amount' => 1500,
            'payment_method' => 'cash',
        ]);
        $this->assertDatabaseHas('receipts', ['case_id' => $case->id]);

        $this->apiDelete('/api/v1/cases/' . $case->id)->assertStatus(422);
        $this->assertDatabaseHas('cases', ['id' => $case->id, 'deleted_at' => null]);
    }

    public function test_private_document_download_is_permission_gated(): void
    {
        Storage::fake('private');
        $case = \App\Models\LegalCase::create([
            'code' => 'CASE-W-0003', 'title' => 'قضية مستند',
            'client_id' => $this->client->id, 'lawyer_id' => $this->lawyer->id,
        ]);
        Storage::disk('private')->put('documents/test.txt', 'SERET CONTENT');

        $this->apiPost('/api/v1/documents', [
            'title' => 'مذكرة سرية',
            'case_id' => $case->id,
            'file' => UploadedFile::fake()->create('memo.txt', 10, 'text/plain'),
        ])->assertCreated();

        $document = Document::firstOrFail();
        $this->assertStringStartsWith('documents/', $document->file_path);
        $this->assertFalse(Storage::disk('private')->exists('public/' . $document->file_path));

        $viewer = $this->actingAsRole('viewer');
        $this->apiGet('/api/v1/documents/' . $document->id . '/download', $viewer)->assertForbidden();

        $manager = \App\Models\User::whereHas('roles', fn ($q) => $q->where('slug', 'office-manager'))->firstOrFail();
        $this->actingAs($manager, 'sanctum')->withHeader('Accept', 'application/json')
            ->get('/api/v1/documents/' . $document->id . '/download')
            ->assertOk();
    }
}

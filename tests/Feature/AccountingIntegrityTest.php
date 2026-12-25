<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private AccountingService $accounting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBaseline();
        $this->actingAsRole('accountant');
        $this->accounting = app(AccountingService::class);
    }

    private function balancedLines(string $amount = '1000.00'): array
    {
        return [
            ['account_id' => '1110', 'debit' => $amount, 'credit' => 0],
            ['account_id' => '4110', 'debit' => 0, 'credit' => $amount],
        ];
    }

    public function test_unbalanced_entry_is_rejected(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->accounting->createDraft([
            'entry_date' => now()->toDateString(),
            'type' => 'general',
            'description' => 'قيد غير متوازن',
        ], [
            ['account_id' => '1110', 'debit' => 100, 'credit' => 0],
            ['account_id' => '4110', 'debit' => 0, 'credit' => 90],
        ]);
    }

    public function test_posted_entry_cannot_be_edited_or_deleted_but_can_be_reversed(): void
    {
        $entry = $this->accounting->createDraft([
            'entry_date' => now()->toDateString(),
            'type' => 'manual',
            'description' => 'قيد تجريبي',
            'reference' => 'TEST-MANUAL-001',
        ], $this->balancedLines(), true);

        $this->assertSame('posted', $entry->status);

        $this->apiPut('/api/v1/journal-entries/' . $entry->id, [
            'entry_date' => now()->toDateString(),
            'description' => 'تعديل ممنوع',
            'lines' => $this->balancedLines(),
        ])->assertStatus(422);

        $this->apiDelete('/api/v1/journal-entries/' . $entry->id)->assertStatus(422);

        $reverse = $this->apiPost('/api/v1/journal-entries/' . $entry->id . '/reverse', ['reason' => 'تصحيح']);
        $reverse->assertOk();
        $this->assertSame('reversed', $entry->fresh()->status);
        $reversalId = $reverse->json('data.id');
        $reversal = JournalEntry::findOrFail($reversalId);
        $this->assertSame('posted', $reversal->status);
        $this->assertSame('1000.00', $reversal->total_debit);
        $this->assertSame('1000.00', $reversal->total_credit);
        $this->assertSame('REV-' . $entry->code, $reversal->reference);

        // Posting the same reference twice must be impossible
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->accounting->createDraft([
            'entry_date' => now()->toDateString(),
            'type' => 'manual',
            'description' => 'تكرار',
            'reference' => 'TEST-MANUAL-001',
        ], $this->balancedLines(), true);
    }

    public function test_closed_period_blocks_posting(): void
    {
        $period = AccountingPeriod::create([
            'fiscal_year_id' => \App\Models\FiscalYear::firstOrFail()->id,
            'name' => 'فترة مقفلة',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
            'is_closed' => true,
            'closed_at' => now(),
            'closed_by' => auth()->id(),
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->accounting->createDraft([
            'entry_date' => now()->toDateString(),
            'type' => 'manual',
            'description' => 'قيد في فترة مقفلة',
        ], $this->balancedLines(), true);
    }

    public function test_trial_balance_totals_are_equal_after_posting(): void
    {
        $this->accounting->createDraft([
            'entry_date' => now()->toDateString(),
            'type' => 'manual',
            'description' => 'قيد متوازن',
        ], $this->balancedLines('2500.00'), true);

        $this->apiGet('/api/v1/reports/trial_balance')
            ->assertOk()
            ->assertJsonPath('data.totals.debit', 2500)
            ->assertJsonPath('data.totals.credit', 2500);
    }

    public function test_group_account_cannot_receive_direct_posting(): void
    {
        $group = ChartOfAccount::where('code', '1000')->firstOrFail();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->accounting->createDraft([
            'entry_date' => now()->toDateString(),
            'type' => 'manual',
            'description' => 'قيد على حساب رئيسي',
        ], [
            ['account_id' => $group->id, 'debit' => 100, 'credit' => 0],
            ['account_id' => '4110', 'debit' => 0, 'credit' => 100],
        ]);
    }
}

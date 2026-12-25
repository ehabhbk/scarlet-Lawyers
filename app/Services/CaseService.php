<?php

namespace App\Services;

use App\Models\CaseLawyer;
use App\Models\Client;
use App\Models\LegalCase;
use App\Models\Lawyer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CaseService
{
    public function __construct(
        private readonly CodeGenerator $codes,
        private readonly AuditService $audit,
    ) {}

    public function create(array $data): LegalCase
    {
        if (empty($data['client_id']) || empty($data['lawyer_id'])) {
            throw ValidationException::withMessages([
                'client_id' => 'يجب تحديد الموكل لإنشاء القضية.',
                'lawyer_id' => 'يجب تحديد المحامي المسؤول لإنشاء القضية.',
            ]);
        }

        return DB::transaction(function () use ($data) {
            $client = Client::findOrFail($data['client_id']);
            $lawyer = Lawyer::findOrFail($data['lawyer_id']);

            $agreedFee = (float) ($data['agreed_fee'] ?? 0);
            $paidAmount = (float) ($data['paid_amount'] ?? 0);

            $case = LegalCase::create(array_merge($data, [
                'code' => $data['code'] ?? $this->codes->next('CASE'),
                'status' => $data['status'] ?? 'new',
                'opened_at' => $data['opened_at'] ?? now()->toDateString(),
                'client_address' => $data['client_address'] ?? $client->address,
                'client_phone' => $data['client_phone'] ?? $client->primary_phone,
                'client_email' => $data['client_email'] ?? $client->email,
                'court_name' => $data['court_name'] ?? (\App\Models\Court::find($data['court_id'] ?? null)?->name),
                'judge_name' => $data['judge_name'] ?? (\App\Models\Judge::find($data['judge_id'] ?? null)?->name),
                'remaining_amount' => number_format(max(0, $agreedFee - $paidAmount), 2, '.', ''),
                'created_by' => auth()->id(),
            ]));

            CaseLawyer::create([
                'case_id' => $case->id,
                'lawyer_id' => $lawyer->id,
                'role' => 'responsible',
                'commission_rate' => $lawyer->commission_rate,
            ]);

            foreach ((array) ($data['associated_lawyer_ids'] ?? []) as $associatedId) {
                if ((int) $associatedId === $lawyer->id) {
                    continue;
                }
                $associated = Lawyer::find($associatedId);
                if ($associated) {
                    CaseLawyer::firstOrCreate(
                        ['case_id' => $case->id, 'lawyer_id' => $associated->id],
                        ['role' => 'associated', 'commission_rate' => $associated->commission_rate]
                    );
                }
            }
            $case->update(['associated_lawyers' => collect($data['associated_lawyer_ids'] ?? [])->map('intval')->values()->all()]);

            foreach ((array) ($data['parties'] ?? []) as $party) {
                if (! empty($party['name'])) {
                    $case->parties()->create($party);
                }
            }

            $this->audit->log('case.created', $case, null, $case->only(['code', 'title', 'client_id', 'lawyer_id', 'status', 'agreed_fee']));

            return $case->load(['client', 'lawyer', 'court', 'caseLawyers.lawyer', 'parties']);
        });
    }

    public function update(LegalCase $case, array $data): LegalCase
    {
        return DB::transaction(function () use ($case, $data) {
            $old = $case->only(['title', 'status', 'lawyer_id', 'client_id', 'agreed_fee', 'paid_amount']);
            $originalLawyerId = $case->lawyer_id;

            if (isset($data['agreed_fee']) || isset($data['paid_amount'])) {
                $agreed = (float) ($data['agreed_fee'] ?? $case->agreed_fee);
                $paid = (float) ($data['paid_amount'] ?? $case->paid_amount);
                $data['remaining_amount'] = number_format(max(0, $agreed - $paid), 2, '.', '');
            }

            $data['updated_by'] = auth()->id();
            $case->update($data);

            if (! empty($data['lawyer_id']) && (int) $data['lawyer_id'] !== $originalLawyerId) {
                CaseLawyer::updateOrCreate(
                    ['case_id' => $case->id, 'lawyer_id' => $data['lawyer_id']],
                    ['role' => 'responsible']
                );
                CaseLawyer::where('case_id', $case->id)
                    ->where('lawyer_id', $originalLawyerId)
                    ->where('role', 'responsible')
                    ->update(['role' => 'associated']);
            }

            if (isset($data['associated_lawyer_ids'])) {
                $ids = array_map('intval', (array) $data['associated_lawyer_ids']);
                $case->caseLawyers()->where('role', 'associated')->whereNotIn('lawyer_id', $ids)->delete();
                foreach ($ids as $id) {
                    if ($id !== (int) $case->lawyer_id) {
                        CaseLawyer::firstOrCreate(
                            ['case_id' => $case->id, 'lawyer_id' => $id],
                            ['role' => 'associated']
                        );
                    }
                }
                $case->update(['associated_lawyers' => $ids]);
            }

            if (isset($data['parties']) && is_array($data['parties'])) {
                $case->parties()->delete();
                foreach ($data['parties'] as $party) {
                    if (! empty($party['name'])) {
                        $case->parties()->create($party);
                    }
                }
            }

            $this->audit->log('case.updated', $case, $old, $case->only(['title', 'status', 'lawyer_id', 'client_id', 'agreed_fee', 'paid_amount']));

            return $case->load(['client', 'lawyer', 'court', 'caseLawyers.lawyer', 'parties']);
        });
    }

    public function delete(LegalCase $case): void
    {
        if ($case->journalEntries()->exists() || $case->invoices()->exists() || $case->documents()->exists() || $case->receipts()->exists() || $case->payments()->exists()) {
            throw ValidationException::withMessages(['case' => 'لا يمكن حذف قضية مرتبطة بعمليات مالية أو مستندات. يُفضل أرشفتها بتغيير الحالة.']);
        }

        $this->audit->log('case.deleted', $case, $case->toArray(), null);
        $case->delete();
    }
}

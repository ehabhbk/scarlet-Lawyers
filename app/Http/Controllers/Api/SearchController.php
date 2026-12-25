<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appeal;
use App\Models\CaseSession;
use App\Models\Client;
use App\Models\Court;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Lawyer;
use App\Models\LegalCase;
use App\Models\Payment;
use App\Models\Receipt;
use App\Services\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(private readonly AccessService $access) {}

    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['data' => []]);
        }

        $user = auth()->user();
        $like = '%' . $q . '%';
        $results = [];

        $cases = $this->access->scopeCases(LegalCase::query(), $user)
            ->where(fn ($s) => $s->where('code', 'like', $like)->orWhere('title', 'like', $like)->orWhere('court_case_number', 'like', $like)->orWhere('court_name', 'like', $like))
            ->limit(8)->get(['id', 'code', 'title', 'status', 'court_name']);
        foreach ($cases as $c) {
            $results[] = ['type' => 'قضية', 'title' => $c->code . ' — ' . $c->title, 'subtitle' => $c->court_name, 'url' => '/cases/' . $c->id];
        }

        if ($user->hasPermission('clients.view')) {
            foreach (Client::where(fn ($s) => $s->where('name', 'like', $like)->orWhere('code', 'like', $like)->orWhere('primary_phone', 'like', $like)->orWhere('national_id', 'like', $like))->limit(8)->get(['id', 'code', 'name', 'primary_phone']) as $c) {
                $results[] = ['type' => 'موكل', 'title' => $c->code . ' — ' . $c->name, 'subtitle' => $c->primary_phone, 'url' => '/clients/' . $c->id];
            }
        }
        if ($user->hasPermission('lawyers.view')) {
            foreach (Lawyer::where(fn ($s) => $s->where('full_name', 'like', $like)->orWhere('employee_code', 'like', $like)->orWhere('phone', 'like', $like))->limit(8)->get(['id', 'employee_code', 'full_name', 'specialization']) as $l) {
                $results[] = ['type' => 'محامي', 'title' => $l->full_name, 'subtitle' => $l->employee_code . ' — ' . $l->specialization, 'url' => '/lawyers/' . $l->id];
            }
        }

        $visibleIds = $this->access->scopeCases(LegalCase::query(), $user)->pluck('id');
        if ($user->hasPermission('hearings.view')) {
            foreach (CaseSession::whereIn('case_id', $visibleIds)->where(fn ($s) => $s->where('code', 'like', $like)->orWhere('court_name', 'like', $like))->limit(6)->get(['id', 'code', 'case_id', 'hearing_date']) as $h) {
                $results[] = ['type' => 'جلسة', 'title' => $h->code, 'subtitle' => (string) $h->hearing_date, 'url' => '/hearings/' . $h->id];
            }
        }
        if ($user->hasPermission('appeals.view')) {
            foreach (Appeal::whereIn('case_id', $visibleIds)->where('code', 'like', $like)->limit(6)->get(['id', 'code', 'case_id']) as $a) {
                $results[] = ['type' => 'استئناف', 'title' => $a->code, 'subtitle' => '', 'url' => '/appeals'];
            }
        }
        foreach (['invoices' => Invoice::class, 'receipts' => Receipt::class, 'payments' => Payment::class] as $module => $model) {
            if (! $user->hasPermission($module . '.view')) {
                continue;
            }
            foreach ($model::where('code', 'like', $like)->limit(5)->get(['id', 'code']) as $doc) {
                $results[] = ['type' => $module === 'invoices' ? 'فاتورة' : ($module === 'receipts' ? 'سند قبض' : 'سند صرف'), 'title' => $doc->code, 'subtitle' => '', 'url' => '/' . $module];
            }
        }
        if ($user->hasPermission('courts.view')) {
            foreach (Court::where('name', 'like', $like)->limit(5)->get(['id', 'name', 'city']) as $court) {
                $results[] = ['type' => 'محكمة', 'title' => $court->name, 'subtitle' => $court->city, 'url' => '/courts'];
            }
        }
        if ($user->hasPermission('documents.view')) {
            foreach (Document::where(fn ($s) => $s->where('title', 'like', $like)->orWhere('original_name', 'like', $like))->limit(5)->get(['id', 'title', 'original_name']) as $d) {
                $results[] = ['type' => 'مستند', 'title' => $d->title, 'subtitle' => $d->original_name, 'url' => '/documents'];
            }
        }

        return response()->json(['data' => array_slice($results, 0, 30)]);
    }
}

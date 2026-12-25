<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\LegalCase;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\CaseService;
use App\Services\CodeGenerator;
use App\Services\HearingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResourceController extends Controller
{
    protected string $resource = '';

    public function __construct(
        protected readonly AccessService $access,
        protected readonly AuditService $audit,
        protected readonly CodeGenerator $codes,
        protected readonly AccountingService $accounting,
        protected readonly CaseService $caseService,
        protected readonly HearingService $hearingService,
    ) {
        if ($this->resource === '') {
            $this->resource = (string) request()->route('resource', '');
        }
    }

    protected function spec(): array
    {
        $spec = ResourceRegistry::get($this->resource);
        abort_if(! $spec, 404, 'المورد غير موجود');

        return $spec;
    }

    protected function module(): string
    {
        return $this->spec()['permission'];
    }

    protected function authorizeAction(string $action): void
    {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return;
        }
        if ($user->hasPermission($this->module() . '.' . $action)) {
            return;
        }
        // Lawyers may view cases assigned to them even with a scoped cases.view permission.
        if ($this->resource === 'cases' && $action === 'view' && $user->lawyerId()) {
            return;
        }
        abort(403, 'لا تملك صلاحية ' . $action . ' على هذا القسم.');
    }

    protected function query(Request $request): Builder
    {
        $spec = $this->spec();
        /** @var Builder $query */
        $query = $spec['model']::query();

        if (! empty($spec['with'])) {
            $query->with($spec['with']);
        }

        $user = auth()->user();
        $scope = $spec['scope'] ?? null;
        if ($scope === 'cases') {
            $this->access->scopeCases($query, $user);
        } elseif ($scope === 'case_related') {
            $this->access->scopeCaseRelated($query, $user, 'case_id');
        } elseif ($scope === 'case_related_nullable' && ! $user->canViewAllCases()) {
            $lawyerId = $user->lawyerId();
            $visibleIds = $this->access->scopeCases(LegalCase::query(), $user)->pluck('id');
            $query->where(function (Builder $q) use ($visibleIds, $lawyerId, $user) {
                $q->whereIn('case_id', $visibleIds)->orWhere('assigned_to', $user->id);
                if ($lawyerId) {
                    $q->orWhere('lawyer_id', $lawyerId);
                }
            });
        }

        if ($this->resource === 'documents' && ! $user->hasPermission('documents.view_all') && ! $user->isSuperAdmin()) {
            $query->where(function (Builder $q) use ($user) {
                $q->where('uploaded_by', $user->id)
                    ->orWhereIn('case_id', $this->access->scopeCases(LegalCase::query(), $user)->pluck('id'));
            });
        }

        if ($this->resource === 'notifications' && ! $user->isSuperAdmin()) {
            $query->where(fn (Builder $q) => $q->where('user_id', $user->id)->orWhereNull('user_id'));
        }

        if (! ($spec['softDeletes'] ?? false) || $request->boolean('trashed')) {
            // default: exclude trashed when softDeletes; include only when explicitly requested
        }

        $table = $query->getModel()->getTable();
        if ($search = trim((string) $request->query('q', ''))) {
            $columns = $spec['search'] ?? [];
            if (! empty($columns)) {
                $query->where(function (Builder $q) use ($columns, $search, $table) {
                    foreach ($columns as $column) {
                        $q->orWhere($table . '.' . $column, 'like', '%' . $search . '%');
                    }
                });
            }
        }

        foreach ($spec['filters'] ?? [] as $filter) {
            $value = $request->query($filter);
            if ($value === null || $value === '' || $value === 'all') {
                continue;
            }
            if (in_array($filter, ['from', 'to'], true)) {
                $dateColumn = match ($this->resource) {
                    'journal-entries' => 'entry_date',
                    'receipts' => 'receipt_date',
                    'payments' => 'payment_date',
                    'invoices' => 'issue_date',
                    'expenses' => 'expense_date',
                    'revenues' => 'revenue_date',
                    'hearings' => 'hearing_date',
                    'judgments' => 'judgment_date',
                    default => 'created_at',
                };
                $query->whereDate($table . '.' . $dateColumn, $filter === 'from' ? '>=' : '<=', $value);
            } elseif (str_contains($filter, '.')) {
                $query->whereHas(explode('.', $filter)[0], fn ($sub) => $sub->where(explode('.', $filter)[1], $value));
            } else {
                $query->where($table . '.' . $filter, $value);
            }
        }

        $sort = (string) $request->query('sort', $spec['sort'] ?? 'id');
        $allowedSort = array_unique(array_merge(['id', 'created_at', 'updated_at'], $spec['search'] ?? [], $spec['filters'] ?? [], (array) ($spec['sort'] ?? [])));
        if (! in_array($sort, $allowedSort, true)) {
            $sort = $spec['sort'] ?? 'id';
        }
        $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($table . '.' . $sort, $dir);

        return $query;
    }

    public function index(Request $request): JsonResponse|BinaryFileResponse
    {
        $this->authorizeAction('view');
        $query = $this->query($request);

        if ($request->query('export') === 'xlsx' || $request->query('export') === 'csv') {
            $this->authorizeAction('export');
            $rows = $query->limit(5000)->get()->map(fn ($m) => collect($m->toArray())
                ->filter(fn ($v, $k) => ! is_array($v) && ! is_object($v))
                ->all())->all();

            return Excel::download(new class($rows) implements FromCollection, WithHeadings
            {
                public function __construct(private readonly array $rows) {}

                public function collection(): \Illuminate\Support\Collection
                {
                    return collect($this->rows);
                }

                public function headings(): array
                {
                    return $this->rows[0] ? array_keys($this->rows[0]) : [];
                }
            }, $this->resource . '-' . now()->format('Ymd-His') . '.' . ($request->query('export') === 'csv' ? 'csv' : 'xlsx'));
        }

        if ($request->boolean('all')) {
            return response()->json(['data' => $query->limit(500)->get()]);
        }

        $perPage = min(100, max(1, (int) $request->query('per_page', 20)));

        return response()->json(['data' => $query->paginate($perPage)]);
    }

    public function show(Request $request): JsonResponse
    {
        $id = (int) $request->route('id');
        $this->authorizeAction('view');
        $model = $this->spec()['model']::with($this->spec()['with'] ?? [])->findOrFail($id);

        if ($this->resource === 'cases') {
            abort_unless($this->access->canViewCase(auth()->user(), $model), 403);
        }
        if ($this->resource === 'documents') {
            abort_unless(auth()->user()->can('view', $model), 403);
        }

        return response()->json(['data' => $model]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAction('create');
        $spec = $this->spec();
        $data = $request->validate($spec['rules']);
        $data = $this->prepareData($data);

        $model = DB::transaction(function () use ($spec, $data) {
            if (! empty($spec['service'])) {
                return app($spec['service'])->create($data);
            }

            return match ($this->resource) {
                'cases' => $this->caseService->create($data),
                'hearings' => $this->hearingService->create($data),
                'chart-of-accounts' => $this->createAccount($data),
                'journal-entries' => $this->accounting->createDraft($data, $data['lines'], (bool) ($data['post_now'] ?? false)),
                'users' => $this->createUser($data),
                'roles' => $this->createRole($data),
                default => $this->createModel($spec['model'], $data),
            };
        });

        $this->audit->log($this->resource . '.created', $model, null, $model->only(array_keys($data)));

        return response()->json(['message' => 'تمت الإضافة بنجاح.', 'data' => $model->load($spec['with'] ?? [])], 201);
    }

    public function update(Request $request): JsonResponse
    {
        $id = (int) $request->route('id');
        $this->authorizeAction('update');
        $spec = $this->spec();
        $model = $spec['model']::findOrFail($id);

        if ($this->resource === 'journal-entries' && $model->status !== 'draft') {
            throw ValidationException::withMessages(['status' => 'لا يمكن تعديل قيد مرحّل. استخدم العكس المحاسبي.']);
        }
        if (! empty($spec['service']) && $model->journal_entry_id && $model->journalEntry?->status === 'posted') {
            throw ValidationException::withMessages(['document' => 'لا يمكن تعديل مستند مالي مرحّل. يجب عكس القيد المحاسبي أولاً.']);
        }
        if ($this->resource === 'cases') {
            abort_unless($this->access->canViewCase(auth()->user(), $model), 403);
        }

        $rules = [];
        foreach ($spec['rules'] as $field => $rule) {
            $rules[$field] = is_array($rule)
                ? array_map(function ($r) use ($id) {
                    if (! is_string($r) || ! str_starts_with($r, 'unique:')) {
                        return $r;
                    }
                    $parts = explode(',', $r);
                    $parts[2] = (string) $id;
                    $parts[3] = $parts[3] ?? 'id';

                    return implode(',', array_slice($parts, 0, 4));
                }, $rule)
                : $rule;
        }
        if ($this->resource === 'users' && isset($rules['password'])) {
            $rules['password'] = ['nullable', 'string', 'min:8'];
        }

        $data = $request->validate($rules);
        $data = $this->prepareData($data);

        $updated = DB::transaction(function () use ($spec, $model, $data) {
            return match ($this->resource) {
                'cases' => $this->caseService->update($model, $data),
                'journal-entries' => $this->updateDraftEntry($model, $data),
                'users' => $this->updateUser($model, $data),
                'roles' => $this->updateRole($model, $data),
                'chart-of-accounts' => $this->updateAccount($model, $data),
                default => $this->updateModel($model, $data),
            };
        });

        $this->audit->log($this->resource . '.updated', $updated, $model->getOriginal(), $updated->only(array_keys($data)));

        return response()->json(['message' => 'تم التحديث بنجاح.', 'data' => $updated->load($spec['with'] ?? [])]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $id = (int) $request->route('id');
        $this->authorizeAction('delete');
        $spec = $this->spec();
        $model = $spec['model']::findOrFail($id);

        if ($this->resource === 'journal-entries' && $model->status !== 'draft') {
            throw ValidationException::withMessages(['entry' => 'لا يمكن حذف قيد مرحّل.']);
        }
        if (! empty($spec['service']) && $model->journal_entry_id && $model->journalEntry?->status === 'posted') {
            throw ValidationException::withMessages(['document' => 'لا يمكن حذف مستند مالي مرحّل. استخدم العكس المحاسبي.']);
        }
        if ($this->resource === 'chart-of-accounts' && $model->lines()->exists()) {
            throw ValidationException::withMessages(['account' => 'لا يمكن حذف حساب مرتبط بقيود مالية.']);
        }
        if ($this->resource === 'cases') {
            $this->caseService->delete($model);

            return response()->json(['message' => 'تم حذف القضية.']);
        }
        if ($this->resource === 'hearings') {
            $this->hearingService->delete($model);

            return response()->json(['message' => 'تم حذف الجلسة.']);
        }
        if ($this->resource === 'users' && $model->id === auth()->id()) {
            throw ValidationException::withMessages(['user' => 'لا يمكنك حذف حسابك الحالي.']);
        }
        if ($this->resource === 'documents') {
            abort_unless(auth()->user()->can('delete', $model), 403);
            app(\App\Services\DocumentService::class)->delete($model);

            return response()->json(['message' => 'تم حذف المستند.']);
        }

        $old = $model->toArray();
        $this->audit->log($this->resource . '.deleted', $model, $old, null);

        if ($spec['softDeletes'] ?? false) {
            $model->delete();
        } else {
            $model->delete();
        }

        return response()->json(['message' => 'تم الحذف بنجاح.']);
    }

    public function restore(Request $request): JsonResponse
    {
        $id = (int) $request->route('id');
        $this->authorizeAction('delete');
        $model = $this->spec()['model']::withTrashed()->findOrFail($id);
        $model->restore();
        $this->audit->log($this->resource . '.restored', $model);

        return response()->json(['message' => 'تمت الاستعادة بنجاح.', 'data' => $model]);
    }

    protected function prepareData(array $data): array
    {
        if ($this->resource === 'chart-of-accounts' && empty($data['level']) && ! empty($data['parent_id'])) {
            $data['level'] = (ChartOfAccount::find($data['parent_id'])?->level ?? 0) + 1;
        }
        if ($this->resource === 'roles' && empty($data['label_ar'])) {
            $data['label_ar'] = $data['name'];
        }

        return $data;
    }

    protected function createModel(string $class, array $data): \Illuminate\Database\Eloquent\Model
    {
        $model = new $class();
        $fillable = $model->getFillable();
        $clean = collect($data)->only($fillable)->all();

        if (in_array('created_by', $fillable, true)) {
            $clean['created_by'] = auth()->id();
        }

        return $class::create($clean);
    }

    protected function updateModel(\Illuminate\Database\Eloquent\Model $model, array $data): \Illuminate\Database\Eloquent\Model
    {
        $clean = collect($data)->only($model->getFillable())->all();
        if (in_array('updated_by', $model->getFillable(), true)) {
            $clean['updated_by'] = auth()->id();
        }
        $model->update($clean);

        return $model;
    }

    protected function createAccount(array $data): ChartOfAccount
    {
        $data['nature'] ??= in_array($data['type'], ['asset', 'expense'], true) ? 'debit' : 'credit';
        $data['level'] ??= $data['parent_id'] ? ((ChartOfAccount::find($data['parent_id'])?->level ?? 0) + 1) : 1;

        return ChartOfAccount::create($data);
    }

    protected function updateAccount(ChartOfAccount $account, array $data): ChartOfAccount
    {
        if (($data['is_group'] ?? false) && $account->lines()->exists()) {
            throw ValidationException::withMessages(['is_group' => 'لا يمكن تحويل حساب مرتبط بقيود إلى حساب رئيسي.']);
        }
        $account->update($data);

        return $account;
    }

    protected function createUser(array $data): User
    {
        $roles = $data['role_ids'] ?? [];
        unset($data['role_ids']);
        $user = User::create($data + ['created_by' => auth()->id()]);
        $user->roles()->sync($roles);

        return $user;
    }

    protected function updateUser(User $user, array $data): User
    {
        $roles = $data['role_ids'] ?? null;
        unset($data['role_ids'], $data['password']);
        if (! empty($data['password'])) {
            $data['password'] = $data['password'];
        }
        $user->update($data);
        if ($roles !== null) {
            $user->roles()->sync($roles);
        }

        return $user;
    }

    protected function createRole(array $data): Role
    {
        $permissions = $data['permission_ids'] ?? [];
        unset($data['permission_ids']);
        $role = Role::create($data);
        $role->permissions()->sync($permissions);

        return $role;
    }

    protected function updateRole(Role $role, array $data): Role
    {
        $permissions = $data['permission_ids'] ?? null;
        unset($data['permission_ids']);
        $role->update($data);
        if ($permissions !== null && ! $role->is_system) {
            $role->permissions()->sync($permissions);
        }

        return $role;
    }

    protected function updateDraftEntry(JournalEntry $entry, array $data): JournalEntry
    {
        $lines = $data['lines'] ?? null;
        $postNow = (bool) ($data['post_now'] ?? false);
        unset($data['lines'], $data['post_now']);
        $entry->update($data);

        if ($lines !== null) {
            [$normalized, $totalDebit, $totalCredit] = $this->accounting->normalizeLines($lines, $data);
            $entry->lines()->delete();
            foreach ($normalized as $line) {
                $entry->lines()->create($line);
            }
            $entry->update(['total_debit' => $totalDebit, 'total_credit' => $totalCredit]);
            $this->accounting->assertBalanced($entry->load('lines'));
        }

        if ($postNow) {
            $this->accounting->post($entry);
        }

        return $entry;
    }
}

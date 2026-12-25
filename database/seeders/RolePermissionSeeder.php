<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    private const ACTIONS = ['view', 'create', 'update', 'delete', 'export', 'print'];

    private const MODULES = [
        'dashboard', 'lawyers', 'clients', 'cases', 'hearings', 'judgments', 'appeals',
        'contracts', 'powers_of_attorney', 'documents', 'tasks', 'accounting',
        'accounting_settings', 'receipts', 'payments', 'invoices', 'revenues', 'expenses',
        'client_accounts', 'lawyer_accounts', 'reports', 'notifications', 'users', 'roles',
        'audit_logs', 'settings', 'courts', 'legal_articles', 'search',
    ];

    private const EXTRA_PERMISSIONS = [
        'dashboard.export',
        'lawyers.view_all', 'cases.view_all', 'documents.view_all', 'documents.download',
        'accounting.post', 'accounting_settings.manage', 'users.manage',
    ];

    public function run(): void
    {
        $now = now();
        $rows = [];
        foreach (self::MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                $rows[] = [
                    'name' => $module . '.' . $action,
                    'module' => $module,
                    'label_ar' => $module . ' — ' . $action,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (self::EXTRA_PERMISSIONS as $name) {
            [$module] = explode('.', $name);
            $rows[] = ['name' => $name, 'module' => $module, 'label_ar' => $name, 'created_at' => $now, 'updated_at' => $now];
        }
        Permission::insertOrIgnore($rows);

        $ids = Permission::pluck('id', 'name');
        $all = $ids->values()->all();

        $excludedFromManager = [
            'accounting.post', 'accounting.delete', 'accounting_settings.manage', 'roles.update', 'roles.delete',
        ];
        $lawyerPermissions = [
            'dashboard.view', 'clients.view', 'lawyers.view', 'courts.view', 'legal_articles.view',
            'cases.view', 'cases.create', 'cases.update', 'cases.export', 'cases.print',
            'hearings.view', 'hearings.create', 'hearings.update', 'hearings.export', 'hearings.print',
            'judgments.view', 'judgments.create', 'judgments.update',
            'appeals.view', 'appeals.create', 'appeals.update',
            'contracts.view', 'contracts.create', 'powers_of_attorney.view',
            'documents.view', 'documents.create', 'documents.download',
            'tasks.view', 'tasks.create', 'tasks.update',
            'client_accounts.view', 'lawyer_accounts.view',
            'reports.view', 'reports.print', 'notifications.view', 'search.view',
        ];
        $accountantPermissions = [
            'dashboard.view', 'dashboard.export', 'clients.view', 'cases.view', 'lawyers.view',
            'hearings.view', 'contracts.view', 'documents.view', 'documents.download',
            'accounting.view', 'accounting.create', 'accounting.update', 'accounting.delete', 'accounting.post', 'accounting.export',
            'accounting_settings.view', 'accounting_settings.create', 'accounting_settings.update', 'accounting_settings.manage',
            'receipts.view', 'receipts.create', 'receipts.update', 'receipts.export', 'receipts.print',
            'payments.view', 'payments.create', 'payments.update', 'payments.export', 'payments.print',
            'invoices.view', 'invoices.create', 'invoices.update', 'invoices.export', 'invoices.print',
            'revenues.view', 'revenues.create', 'revenues.update', 'revenues.export',
            'expenses.view', 'expenses.create', 'expenses.update', 'expenses.export',
            'client_accounts.view', 'client_accounts.export',
            'lawyer_accounts.view', 'lawyer_accounts.create', 'lawyer_accounts.update', 'lawyer_accounts.export',
            'reports.view', 'reports.export', 'reports.print',
            'notifications.view', 'settings.view', 'settings.update', 'search.view',
        ];
        $secretaryPermissions = [
            'dashboard.view', 'clients.view', 'clients.create', 'clients.update', 'clients.export',
            'lawyers.view', 'courts.view', 'legal_articles.view',
            'cases.view', 'cases.create', 'cases.update', 'cases.export', 'cases.print',
            'hearings.view', 'hearings.create', 'hearings.update', 'hearings.print',
            'judgments.view', 'appeals.view', 'contracts.view', 'contracts.create', 'contracts.update',
            'powers_of_attorney.view', 'powers_of_attorney.create', 'powers_of_attorney.update',
            'documents.view', 'documents.create', 'documents.download', 'documents.update',
            'tasks.view', 'tasks.create', 'tasks.update',
            'notifications.view', 'search.view', 'reports.view',
        ];
        $receptionistPermissions = [
            'dashboard.view', 'clients.view', 'clients.create', 'clients.update',
            'lawyers.view', 'cases.view', 'hearings.view', 'documents.view', 'documents.create',
            'tasks.view', 'notifications.view', 'search.view',
        ];
        $viewerPermissions = Permission::where('name', 'like', '%.view')->pluck('id')->all();

        $resolve = fn (array $names) => collect($names)->map(fn ($n) => $ids[$n] ?? null)->filter()->values()->all();

        $roles = [
            'super-admin' => ['المدير العام للنظام', $all],
            'office-manager' => ['مدير المكتب', $ids->reject(fn ($id, $name) => in_array($name, $excludedFromManager, true))->values()->all()],
            'lawyer' => ['محامي', $resolve($lawyerPermissions)],
            'accountant' => ['محاسب', $resolve($accountantPermissions)],
            'secretary' => ['سكرتير', $resolve($secretaryPermissions)],
            'receptionist' => ['موظف استقبال', $resolve($receptionistPermissions)],
            'viewer' => ['مستخدم قراءة فقط', $viewerPermissions],
        ];

        $pivots = [];
        foreach ($roles as $slug => [$label, $permissionIds]) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => $slug, 'label_ar' => $label, 'description' => $label, 'is_system' => true]
            );
            foreach (array_unique($permissionIds) as $pid) {
                $pivots[] = ['permission_id' => $pid, 'role_id' => $role->id];
            }
        }
        DB::table('permission_role')->insertOrIgnore($pivots);

        $admin = User::firstOrCreate(
            ['email' => 'admin@scarlet.local'],
            [
                'name' => 'مدير نظام سكارلت',
                'username' => 'admin',
                'password' => Hash::make('Admin@12345'),
                'status' => 'active',
                'job_title' => 'مدير النظام',
            ]
        );
        DB::table('role_user')->insertOrIgnore([
            'role_id' => Role::where('slug', 'super-admin')->value('id'),
            'user_id' => $admin->id,
        ]);
    }
}

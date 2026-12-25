<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use App\Models\Currency;
use App\Models\FiscalYear;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    private const ACCOUNTS = [
        ['1000', 'الأصول', 'asset', 'debit', true],
        ['1100', 'الأصول المتداولة', 'asset', 'debit', true],
        ['1110', 'الصندوق', 'asset', 'debit', false],
        ['1120', 'البنك', 'asset', 'debit', false],
        ['1130', 'العملاء المدينون', 'asset', 'debit', true],
        ['1131', 'ذمم الموكلين', 'asset', 'debit', false],
        ['1132', 'العهد والسلف', 'asset', 'debit', false],
        ['1200', 'الأصول الثابتة', 'asset', 'debit', true],
        ['1210', 'الأثاث والمعدات', 'asset', 'debit', false],
        ['1220', 'مجمع إهلاك الأصول الثابتة', 'asset', 'credit', false],
        ['2000', 'الالتزامات', 'liability', 'credit', true],
        ['2100', 'الالتزامات المتداولة', 'liability', 'credit', true],
        ['2110', 'الضرائب المستحقة', 'liability', 'credit', false],
        ['2120', 'مستحقات المحامين', 'liability', 'credit', false],
        ['2130', 'المصروفات المستحقة', 'liability', 'credit', false],
        ['2140', 'الرواتب المستحقة', 'liability', 'credit', false],
        ['2200', 'الموردون', 'liability', 'credit', false],
        ['3000', 'حقوق الملكية', 'equity', 'credit', true],
        ['3100', 'رأس المال', 'equity', 'credit', false],
        ['3200', 'الأرباح المحتجزة', 'equity', 'credit', false],
        ['3300', 'جاري الشركاء', 'equity', 'credit', false],
        ['4000', 'الإيرادات', 'revenue', 'credit', true],
        ['4100', 'أتعاب القضايا', 'revenue', 'credit', true],
        ['4110', 'أتعاب فتح القضايا', 'revenue', 'credit', false],
        ['4120', 'أتعاب الجلسات والترافع', 'revenue', 'credit', false],
        ['4130', 'أتعاب الاستشارات', 'revenue', 'credit', false],
        ['4140', 'أتعاب إعداد العقود', 'revenue', 'credit', false],
        ['4190', 'الإيرادات الأخرى', 'revenue', 'credit', false],
        ['5000', 'المصروفات', 'expense', 'debit', true],
        ['5100', 'الرواتب والأجور', 'expense', 'debit', true],
        ['5110', 'الرواتب', 'expense', 'debit', false],
        ['5120', 'عمولات المحامين', 'expense', 'debit', false],
        ['5200', 'مصروفات القضايا', 'expense', 'debit', true],
        ['5210', 'مصروفات المحاكم', 'expense', 'debit', false],
        ['5220', 'الانتقالات', 'expense', 'debit', false],
        ['5230', 'الطباعة والتصوير', 'expense', 'debit', false],
        ['5240', 'الضيافة', 'expense', 'debit', false],
        ['5290', 'المصروفات القانونية', 'expense', 'debit', false],
        ['5300', 'المصروفات الإدارية', 'expense', 'debit', true],
        ['5310', 'إيجار المكتب', 'expense', 'debit', false],
        ['5320', 'الكهرباء والمياه', 'expense', 'debit', false],
        ['5330', 'الإنترنت', 'expense', 'debit', false],
        ['5390', 'مصروفات إدارية أخرى', 'expense', 'debit', false],
    ];

    public function run(): void
    {
        foreach (self::ACCOUNTS as [$code, $name, $type, $nature, $isGroup]) {
            $parentCode = substr($code, 0, 3) . '0';
            if ($code === '1000' || $code === '2000' || $code === '3000' || $code === '4000' || $code === '5000') {
                $parentId = null;
                $level = 1;
            } elseif (in_array(substr($code, 1, 3), ['000', '100', '200', '300', '400', '500'], true)) {
                $parentId = ChartOfAccount::where('code', substr($code, 0, 1) . '000')->value('id');
                $level = 2;
            } else {
                $parentId = ChartOfAccount::where('code', substr($code, 0, 2) . '00')->value('id');
                $level = 3;
            }

            ChartOfAccount::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'name_ar' => $name,
                    'type' => $type,
                    'nature' => $nature,
                    'parent_id' => $parentId,
                    'level' => $level,
                    'is_group' => $isGroup,
                    'allows_entries' => ! $isGroup,
                    'active' => true,
                ]
            );
        }

        Currency::firstOrCreate(['code' => 'USD'], ['name' => 'دولار أمريكي', 'symbol' => '$', 'is_base' => true, 'rate_to_base' => 1]);
        Currency::firstOrCreate(['code' => 'SAR'], ['name' => 'ريال سعودي', 'symbol' => 'ر.س', 'is_base' => false, 'rate_to_base' => 0.2667]);
        Currency::firstOrCreate(['code' => 'EGP'], ['name' => 'جنيه مصري', 'symbol' => 'ج.م', 'is_base' => false, 'rate_to_base' => 0.0205]);

        FiscalYear::firstOrCreate(
            ['name' => (string) now()->year],
            ['start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->endOfYear()->toDateString()]
        );

        $settings = [
            'company.name' => 'مكتب سكارلت للمحاماة',
            'company.phone' => '+970 00 000 000',
            'company.email' => 'info@scarlet-legal.com',
            'company.address' => 'شارع الرئيسي، مبنى سكارلت',
            'accounting.base_currency' => 'USD',
            'accounting.fiscal_year' => (string) now()->year,
            'accounting.tax_rate' => '0',
            'accounting.default_account.cash' => '1110',
            'accounting.default_account.bank' => '1120',
            'accounting.default_account.clients_receivable' => '1131',
            'accounting.default_account.case_fees_revenue' => '4110',
            'accounting.default_account.salaries_expense' => '5110',
            'accounting.default_account.general_expense' => '5390',
            'accounting.default_account.tax_payable' => '2110',
            'notifications.hearing_lead_days' => '2',
            'notifications.expiry_lead_days' => '15',
            'ui.theme' => 'light',
            'ui.locale' => 'ar',
        ];
        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value, 'group' => explode('.', $key)[0], 'type' => 'string']);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Appeal;
use App\Models\AuditLog;
use App\Models\CaseParty;
use App\Models\CaseSession;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Court;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Judge;
use App\Models\Judgment;
use App\Models\Lawyer;
use App\Models\LegalArticle;
use App\Models\LegalCase;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PowerOfAttorney;
use App\Models\Receipt;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\Finance\ExpenseService;
use App\Services\Finance\InvoiceService;
use App\Services\Finance\PayrollService;
use App\Services\Finance\PaymentService;
use App\Services\Finance\ReceiptService;
use App\Services\Finance\RevenueService;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Clearly isolated demo data — never run on a production database.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (LegalCase::exists()) {
            throw new \RuntimeException('البيانات التجريبية مُحمّلة مسبقاً. شغّل: php artisan migrate:fresh --force ثم أعد البذر.');
        }

        mt_srand(2026);
        $this->call([RolePermissionSeeder::class, ChartOfAccountsSeeder::class]);

        $accounting = app(AccountingService::class);
        $invoiceService = app(InvoiceService::class);
        $receiptService = app(ReceiptService::class);
        $paymentService = app(PaymentService::class);
        $expenseService = app(ExpenseService::class);
        $revenueService = app(RevenueService::class);
        $payrollService = app(PayrollService::class);
        $notificationService = app(NotificationService::class);

        // --- Users ---
        $admin = User::where('email', 'admin@scarlet.local')->firstOrFail();
        $staff = [
            ['manager@scarlet.local', 'أحمد المنصور', 'office-manager', 'مدير المكتب'],
            ['accountant@scarlet.local', 'سارة الخطيب', 'accountant', 'المحاسبة'],
            ['secretary@scarlet.local', 'منى الحسن', 'secretary', 'السكرتارية'],
            ['reception@scarlet.local', 'ليلى ناصر', 'receptionist', 'الاستقبال'],
            ['viewer@scarlet.local', 'عمر عبدالله', 'viewer', 'مراجع'],
        ];
        foreach ($staff as [$email, $name, $roleSlug, $title]) {
            $u = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'username' => explode('@', $email)[0],
                'password' => Hash::make('Demo@12345'), 'status' => 'active', 'job_title' => $title,
            ]);
            $u->roles()->sync([Role::where('slug', $roleSlug)->value('id')]);
        }

        $lawyerSpecs = [
            ['lawyer1@scarlet.local', 'د. خالد العلي', 'EMP-001', 'تجاري ومدني', 9000, 20, '2019-03-01'],
            ['lawyer2@scarlet.local', 'د. ريم الشrif', 'EMP-002', 'أحوال شخصية وعقود', 8500, 18, '2020-06-15'],
            ['lawyer3@scarlet.local', 'أ. يوسف القاسم', 'EMP-003', 'جنائي وعمالي', 7500, 15, '2022-01-10'],
        ];
        $lawyers = [];
        foreach ($lawyerSpecs as [$email, $name, $code, $spec, $salary, $rate, $hire]) {
            $u = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'username' => explode('@', $email)[0],
                'password' => Hash::make('Demo@12345'), 'status' => 'active', 'job_title' => 'محامٍ',
            ]);
            $u->roles()->sync([Role::where('slug', 'lawyer')->value('id')]);
            $lawyers[] = Lawyer::firstOrCreate(['user_id' => $u->id], [
                'employee_code' => $code, 'full_name' => $name, 'phone' => '05' . mt_rand(10000000, 99999999),
                'email' => $email, 'address' => 'عمارة سكارلت، الطابق 3',
                'license_number' => 'LIC-' . mt_rand(10000, 99999), 'license_authority' => 'نقابة المحامين',
                'license_expiry' => now()->addYears(2)->toDateString(), 'specialization' => $spec,
                'hire_date' => $hire, 'salary' => $salary, 'commission_rate' => $rate,
                'employment_status' => 'active',
            ]);
        }

        // --- Clients (10) ---
        $clientNames = [
            ['شركة الأفق للاستثمار', 'company'], ['محمد بن سالم', 'individual'], ['مؤسسة النور التجارية', 'institution'],
            ['سارة عبدالرحمن', 'individual'], ['شركة المدار للتكنولوجيا', 'company'], ['خالد إبراهيم', 'individual'],
            ['مجموعة الوفاء العقارية', 'company'], ['نورة السالم', 'individual'], ['مؤسسة الإتقان للاستشارات', 'institution'],
            ['عبدالله الحربي', 'individual'],
        ];
        $clients = [];
        foreach ($clientNames as $i => [$name, $type]) {
            $clients[] = Client::create([
                'code' => 'CLI-' . now()->year . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'type' => $type, 'name' => $name,
                'national_id' => $type === 'individual' ? '1' . str_pad((string) mt_rand(100000000, 999999999), 9, '0', STR_PAD_LEFT) : 'CR-' . mt_rand(100000, 999999),
                'nationality' => 'سعودي', 'primary_phone' => '05' . mt_rand(10000000, 99999999),
                'email' => 'client' . ($i + 1) . '@example.com',
                'address' => 'شارع الملك فهد، الرياض', 'city' => 'الرياض', 'country' => 'السعودية',
                'contact_person' => $type === 'individual' ? null : 'مسؤول التواصل ' . ($i + 1),
            ]);
        }

        // --- Courts & Judges ---
        $courtNames = ['المحكمة التجارية بالرياض', 'المحكمة العامة بالرياض', 'محكمة الأحوال الشخصية', 'المحكمة العمالية', 'محكمة الاستئناف بالرياض'];
        $courts = [];
        foreach ($courtNames as $name) {
            $courts[] = Court::create(['name' => $name, 'type' => str_contains($name, 'تجارية') ? 'تجارية' : 'عامة', 'address' => 'طريق الملك عبدالعزيز', 'city' => 'الرياض']);
        }
        $judges = [];
        foreach (['القاضي ماجد الزهراني', 'القاضية هدى القحطاني', 'القاضي فهد الدوسري', 'القاضية نجوى الغامدي'] as $j) {
            $judges[] = Judge::create(['name' => $j, 'court_id' => $courts[array_rand($courts)]->id, 'title' => 'قاضي']);
        }
        foreach ([
            ['القانون المدني', '2023', '1', 'العقد', 'العقد شريعة المتعاقدين ما لم يخالف النظام العام.'],
            ['نظام المرافعات الشرعية', '2023', '20', 'اختصاص المحكمة', 'تختص المحكمة بالنظر في الدعاوى المرفوعة إليها وفق الاختصاص.'],
            ['نظام الشركات', '2022', '15', 'مسؤولية الشريك', 'تكون مسؤولية الشريك في الشركة ذات المسؤولية المحدودة بقدر حصته.'],
        ] as [$law, $year, $num, $title, $text]) {
            LegalArticle::firstOrCreate(['law_name' => $law, 'law_year' => $year, 'article_number' => $num], ['title' => $title, 'text' => $text]);
        }

        // --- Opening balance journal entry (balanced, posted) ---
        $accounting->createDraft([
            'entry_date' => now()->subMonths(6)->startOfMonth()->toDateString(),
            'type' => 'opening',
            'description' => 'الرصيد الافتتاحي لرأس مال المكتب',
            'reference' => 'OPENING-CAPITAL-2026',
        ], [
            ['account_id' => '1110', 'debit' => 50000, 'credit' => 0],
            ['account_id' => '1120', 'debit' => 120000, 'credit' => 0],
            ['account_id' => '3100', 'debit' => 0, 'credit' => 170000],
        ], true);

        // --- Cases (15) ---
        $statuses = ['new', 'reviewing', 'litigating', 'postponed', 'reserved', 'judged', 'appealed', 'closed', 'litigating', 'new', 'postponed', 'litigating', 'closed', 'judged', 'reviewing'];
        $categories = ['تجاري', 'مدني', 'أحوال شخصية', 'عمالي', 'عقاري', 'جنائي'];
        $caseTitles = [
            'دعوى مطالبة مالية — عقد توريد', 'نزاع عقاري على ملكية أرض', 'دعوى فسخ عقد إيجار',
            'مطالبة تعويض عن أضرار مهنية', 'قسمة تركة وميراث', 'دعوى عمالية — أجر متأخر',
            'نزاع بين شركاء شركة ذات مسؤولية محدودة', 'دعوى إثبات نسب', 'مطالبة بقيمة شيك',
            'دعوى إخلاء عقار تجاري', 'اعتراض على حكم تحكيمي', 'دعوى بطلان عقد بيع',
            'تسوية نزاع تجاري', 'استئناف حكم تجاري', 'دعوى تعويض عن إخلال بالعقد',
        ];
        $cases = [];
        foreach ($caseTitles as $i => $title) {
            $client = $clients[$i % count($clients)];
            $lawyer = $lawyers[$i % count($lawyers)];
            $court = $courts[$i % count($courts)];
            $fee = [15000, 22000, 8000, 18500, 12000, 6500, 30000, 9500, 14000, 11000][$i % 10];
            $paid = ($i % 3 === 0) ? $fee : (int) ($fee * (($i % 4 + 1) / 5));

            $case = LegalCase::create([
                'code' => 'CASE-' . now()->year . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'court_case_number' => 'C-' . now()->year . '/' . (1000 + $i * 17),
                'title' => $title,
                'category' => $categories[$i % count($categories)],
                'type' => $i % 5 === 0 ? 'استئناف' : 'دعوى ابتدائية',
                'litigation_degree' => $i % 5 === 0 ? 'ثانية' : 'أولى',
                'status' => $statuses[$i],
                'opened_at' => now()->subDays(mt_rand(20, 220))->toDateString(),
                'registered_at' => now()->subDays(mt_rand(10, 200))->toDateString(),
                'lawyer_id' => $lawyer->id,
                'client_id' => $client->id,
                'court_id' => $court->id,
                'court_name' => $court->name,
                'court_type' => $court->type,
                'court_address' => $court->address,
                'city' => 'الرياض',
                'circuit' => 'الدائرة ' . ($i % 6 + 1),
                'circuit_number' => (string) ($i % 6 + 1),
                'judge_id' => $judges[$i % count($judges)]->id,
                'judge_name' => $judges[$i % count($judges)]->name,
                'client_address' => $client->address,
                'client_phone' => $client->primary_phone,
                'client_email' => $client->email,
                'plaintiff_name' => $client->name,
                'defendant_name' => $clients[($i + 3) % count($clients)]->name,
                'defendant_capacity' => 'مدعى عليه',
                'subject' => 'المطالبة بالحقوق النظامية الموضحة في صحيفة الدعوى',
                'facts' => 'نص الوقائع التفصيلية للقضية المسجلة في ملف المكتب.',
                'claims' => 'طلب الحكم بالتعويض والمصروفات القضائية',
                'law_name' => 'القانون المدني', 'law_year' => '2023', 'article_number' => (string) ($i + 1),
                'registration_fee' => 500, 'court_fees' => mt_rand(200, 1200),
                'agreed_fee' => $fee, 'paid_amount' => $paid, 'remaining_amount' => max(0, $fee - $paid),
                'payment_method' => 'bank_transfer',
                'due_date' => now()->addDays(mt_rand(-10, 45))->toDateString(),
                'created_by' => $admin->id,
            ]);
            \App\Models\CaseLawyer::create(['case_id' => $case->id, 'lawyer_id' => $lawyer->id, 'role' => 'responsible', 'commission_rate' => $lawyer->commission_rate]);
            if ($i % 4 === 0) {
                $assoc = $lawyers[($i + 1) % count($lawyers)];
                \App\Models\CaseLawyer::firstOrCreate(['case_id' => $case->id, 'lawyer_id' => $assoc->id], ['role' => 'associated', 'commission_rate' => $assoc->commission_rate]);
            }
            CaseParty::create(['case_id' => $case->id, 'side' => 'plaintiff', 'name' => $client->name, 'address' => $client->address, 'phone' => $client->primary_phone]);
            CaseParty::create(['case_id' => $case->id, 'side' => 'defendant', 'name' => $case->defendant_name, 'legal_capacity' => 'مدعى عليه']);
            $cases[] = $case;
        }

        // --- Hearings (20) ---
        $hearings = [];
        for ($i = 0; $i < 20; $i++) {
            $case = $cases[$i % count($cases)];
            $isPast = $i < 10;
            $date = $isPast
                ? now()->subDays(($i + 1) * 3)->toDateString()
                : now()->addDays($i - 8)->toDateString();
            $status = $isPast ? ($i % 4 === 0 ? 'postponed' : 'held') : 'upcoming';
            $session = CaseSession::create([
                'code' => 'HRG-' . now()->year . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'case_id' => $case->id, 'court_id' => $case->court_id,
                'court_name' => $case->court_name, 'judge_name' => $case->judge_name,
                'hearing_date' => $date, 'hearing_time' => sprintf('%02d:00', 9 + ($i % 6)),
                'lawyer_id' => $case->lawyer_id, 'type' => 'مرافعة', 'location' => $case->circuit,
                'status' => $status, 'attendance_status' => $isPast ? 'attended' : null,
                'fee' => 1000 + ($i % 4) * 500,
                'expenses' => 0,
                'outcome' => $isPast && $status === 'held' ? 'تمت المرافعة ورفع الجلسة للحكم' : null,
                'summary' => $isPast ? 'تم عرض المذكرات واستماع أقوال الطرفين.' : null,
                'court_decision' => $isPast && $status === 'held' ? 'تأجيل النظر للجلسة القادمة' : null,
                'postponed' => $status === 'postponed',
                'postpone_reason' => $status === 'postponed' ? 'طلب تأجيل من الطرف المدعى عليه' : null,
                'next_hearing_date' => $status === 'postponed' ? now()->addDays(14)->toDateString() : null,
                'created_by' => $admin->id,
            ]);
            if ($isPast && $i % 3 === 0) {
                $session->sessionExpenses()->create(['description' => 'مواصلات وطباعة مذكرة', 'amount' => 150 + $i * 10, 'date' => $date]);
                $session->expenses = (float) $session->sessionExpenses()->sum('amount');
                $session->save();
            }
            $hearings[] = $session;
        }

        // --- Judgments & Appeals ---
        foreach (array_slice($cases, 4, 6) as $i => $case) {
            Judgment::create([
                'case_id' => $case->id, 'court_id' => $case->court_id, 'court_name' => $case->court_name,
                'judge_name' => $case->judge_name, 'judgment_date' => now()->subDays(20 + $i * 5)->toDateString(),
                'type' => 'حكم ابتدائي', 'operative_part' => 'الحكم بإلزام المدعى عليه بالمدفوعات والمصروفات',
                'reasons' => 'استناداً إلى العقد المبرم بين الطرفين وما ثبت من مستندات',
                'result' => 'لصالح الموكل', 'is_final' => $i % 3 === 0,
                'received_at' => now()->subDays(18 + $i * 5)->toDateString(),
            ]);
        }
        foreach (array_slice($cases, 6, 4) as $i => $case) {
            Appeal::create([
                'code' => 'APP-' . now()->year . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'case_id' => $case->id, 'filed_at' => now()->subDays(8 + $i)->toDateString(),
                'court_id' => $courts[4]->id, 'court_name' => $courts[4]->name,
                'lawyer_id' => $case->lawyer_id, 'appellant' => $case->client?->name, 'respondent' => $case->defendant_name,
                'reasons' => 'الطعن في الحكم الابتدائي لعدم كفاية التسبيب',
                'requests' => 'طلب إلغاء الحكم والقضاء مجدداً', 'fees' => 750,
                'legal_deadline' => now()->addDays(10 + $i)->toDateString(),
                'hearing_date' => now()->addDays(25 + $i)->toDateString(),
            ]);
        }

        // --- Contracts & Powers of Attorney ---
        foreach (array_slice($clients, 0, 6) as $i => $client) {
            Contract::create([
                'code' => 'CTR-' . now()->year . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'type' => 'عقد أتعاب محاماة', 'client_id' => $client->id,
                'counterparty' => 'مكتب سكارلت للمحاماة', 'contract_date' => now()->subMonths(3)->toDateString(),
                'start_date' => now()->subMonths(3)->toDateString(),
                'end_date' => now()->addMonths(6 + $i * 2)->toDateString(),
                'value' => 12000 + $i * 2500, 'terms' => 'أتعاب متفق عليها مع التزام بالسرية المهنية',
                'lawyer_id' => $lawyers[$i % 3]->id, 'status' => 'active',
            ]);
            PowerOfAttorney::create([
                'code' => 'POA-' . now()->year . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'client_id' => $client->id, 'official_number' => 'POA/' . (5000 + $i),
                'issue_date' => now()->subMonths(2)->toDateString(), 'issuing_authority' => 'كاتب العدل بالرياض',
                'expiry_date' => now()->addMonths(3 + $i)->toDateString(),
                'scope' => 'المرافعة والتوقيع والمصالحة في جميع الدرجات',
                'case_id' => $cases[$i]->id, 'status' => 'active',
            ]);
        }

        // --- Tasks ---
        for ($i = 0; $i < 8; $i++) {
            Task::create([
                'code' => 'TSK-' . now()->year . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'title' => ['إعداد مذكرة دفاع', 'مراجعة عقد', 'تقديم مستندات الموكل', 'متابعة حكم', 'إعداد صحيفة استئناف'][$i % 5],
                'description' => 'مهمة مرتبطة بملف القضية ويجب إنجازها قبل الموعد المحدد.',
                'case_id' => $cases[$i]->id, 'lawyer_id' => $lawyers[$i % 3]->id,
                'assigned_to' => $lawyers[$i % 3]->user_id,
                'start_date' => now()->subDays(2)->toDateString(),
                'due_date' => now()->addDays($i + 1)->toDateString(),
                'priority' => ['low', 'medium', 'high', 'urgent'][$i % 4],
                'status' => ['new', 'in_progress', 'completed'][$i % 3],
            ]);
        }

        // --- Financial documents (all post balanced journal entries) ---
        $invoices = [];
        foreach (array_slice($cases, 0, 10) as $i => $case) {
            $amount = (int) ($case->agreed_fee * 0.5);
            $invoices[] = $invoiceService->create([
                'client_id' => $case->client_id, 'case_id' => $case->id,
                'type' => 'أتعاب القضايا', 'issue_date' => now()->subDays(60 - $i * 4)->toDateString(),
                'due_date' => now()->addDays(15 - $i * 2)->toDateString(),
                'items' => [[
                    'description' => 'أتعاب مهنية — ' . $case->title,
                    'service_type' => 'أتعاب فتح القضايا',
                    'quantity' => 1, 'unit_price' => $amount, 'discount' => 0, 'tax' => 0,
                ]],
            ]);
        }

        $receipts = [];
        foreach (array_slice($invoices, 0, 8) as $i => $invoice) {
            $receipts[] = $receiptService->create([
                'receipt_date' => now()->subDays(45 - $i * 4)->toDateString(),
                'client_id' => $invoice->client_id, 'case_id' => $invoice->case_id,
                'amount' => min((float) $invoice->total, 6000 + $i * 500),
                'payment_method' => $i % 2 ? 'bank_transfer' : 'cash',
                'description' => 'دفعة من الموكل مقابل أتعاب',
                'invoice_id' => $invoice->id,
            ]);
        }

        foreach (array_slice($cases, 0, 8) as $i => $case) {
            $paymentService->create([
                'payment_date' => now()->subDays(30 - $i * 3)->toDateString(),
                'beneficiary' => ['محكمة الرياض', 'مكتب الطباعة', 'خبير قضائي', 'شركة الترجمة'][$i % 4],
                'expense_type' => 'رسوم قضائية', 'case_id' => $case->id,
                'amount' => 300 + $i * 75, 'payment_method' => $i % 2 ? 'bank_transfer' : 'cash',
                'description' => 'مصروف مرتبط بالقضية ' . $case->code,
            ]);
        }

        foreach ([
            ['إيجار المكتب', 4500, '5310'], ['الكهرباء والمياه', 620, '5320'],
            ['الإنترنت', 350, '5330'], ['الطباعة والتصوير', 280, '5230'],
            ['مصروفات المحاكم', 1400, '5210'], ['الانتقالات', 540, '5220'],
        ] as $i => [$category, $amount, $accountCode]) {
            $expenseService->create([
                'expense_date' => now()->subDays(40 - $i * 5)->toDateString(),
                'category' => $category, 'amount' => $amount,
                'case_id' => $i >= 4 ? $cases[$i]->id : null,
                'account_id' => \App\Models\ChartOfAccount::where('code', $accountCode)->value('id'),
                'description' => $category . ' — مصروف تشغيلي',
            ]);
        }

        foreach ([
            ['أتعاب الاستشارات', 3500], ['أتعاب الجلسات', 2200], ['أتعاب إعداد العقود', 1800],
            ['أتعاب الترافع', 4200], ['إيرادات أخرى', 900],
        ] as $i => [$category, $amount]) {
            $revenueService->create([
                'revenue_date' => now()->subDays(50 - $i * 7)->toDateString(),
                'category' => $category, 'amount' => $amount,
                'case_id' => $cases[$i]->id, 'client_id' => $cases[$i]->client_id,
                'lawyer_id' => $lawyers[$i % 3]->id, 'create_commission' => true,
                'description' => $category . ' محصّلة',
            ]);
        }

        $payrollService->create([
            'lawyer_id' => $lawyers[0]->id, 'month' => now()->subMonth()->month,
            'year' => now()->subMonth()->year, 'basic_salary' => 9000, 'allowances' => 800, 'deductions' => 200,
        ]);

        // --- Private documents (metadata + sample files) ---
        Storage::disk('private')->makeDirectory('documents/demo');
        foreach (array_slice($cases, 0, 6) as $i => $case) {
            $fileName = 'مستند-قضية-' . $case->code . '.txt';
            $path = 'documents/demo/' . $case->code . '.txt';
            Storage::disk('private')->put($path, "SCARLET DEMO DOCUMENT\nCase: {$case->code}\nTitle: {$case->title}\n");
            $doc = Document::create([
                'code' => 'DOC-' . now()->year . '-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'title' => 'مذكرة قانونية — ' . $case->title,
                'category' => ['pleading', 'memo', 'contract', 'poa', 'receipt', 'judgment'][$i],
                'description' => 'مستند تجريبي مرتبط بالقضية',
                'original_name' => $fileName, 'file_path' => $path,
                'mime_type' => 'text/plain', 'size' => Storage::disk('private')->size($path),
                'version' => 1, 'case_id' => $case->id, 'client_id' => $case->client_id,
                'uploaded_by' => $admin->id,
            ]);
            \App\Models\CaseDocument::create(['case_id' => $case->id, 'document_id' => $doc->id, 'category' => $doc->category, 'created_by' => $admin->id]);
        }

        // --- Notifications & audit sample ---
        $notificationService->create($lawyers[0]->user_id, 'hearing_reminder', 'جلسة قريبة', 'لديك جلسة خلال الأيام القادمة', ['case_id' => $cases[0]->id]);
        $notificationService->create(null, 'system', 'مرحباً بك في SCARLET', 'تم تهيئة بيانات تجريبية للنظام.');
        AuditLog::create(['user_id' => $admin->id, 'action' => 'demo.seeded', 'model_type' => 'System', 'ip_address' => '127.0.0.1', 'new_values' => ['cases' => count($cases), 'hearings' => count($hearings)]]);

        $this->command?->info('SCARLET demo data seeded successfully.');
    }
}

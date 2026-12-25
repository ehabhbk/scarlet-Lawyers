# SCARLET — إدارة مكتب المحاماة (Backend)

واجهة خلفية بلارافل 12 لإدارة مكتب محاماة عربي (RTL): القضايا، الموكلون، المحامون، الجلسات، الأحكام، العقود، الوكالات، المحاسبة المزدوجة، الصلاحيات، والتقارير.

## المتطلبات
- PHP 8.2+ (مع امتدادات `mbstring`, `pdo_mysql`, `bcmath`, `fileinfo`, `dom`)
- Composer 2
- MySQL 8+ أو MariaDB 10.4+
- PHP 8.2.4 / MariaDB 10.4 وُثّقت محلياً على XAMPP

## التثبيت والتشغيل

```bash
composer install
cp .env.example .env
php artisan key:generate
```

اضبط اتصال قاعدة البيانات في `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lawyers
DB_USERNAME=root
DB_PASSWORD=
FRONTEND_URL=http://localhost:5173
```

ثم شغّل الترحيل والبذر الأساسي (آمن للإنتاج: ينشئ الأدوار والصلاحيات وشجرة الحسابات والمستخدم الإداري فقط):

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan serve --host=127.0.0.1 --port=8000
```

### البيانات التجريبية (بيئة التطوير فقط)
البذر التجريبي محمي بشرط `LegalCase::exists()` لمنع تكراره أو تلوث بيانات الإنتاج. لإعادة تعيين البيانات التجريبية:

```bash
php artisan migrate:fresh --force
php artisan db:seed --class=DemoDataSeeder --force
```

> `php artisan db:seed --force` وحده لا يحمّل البيانات التجريبية.

### حسابات الدخول التجريبية
| الدور | البريد | كلمة المرور |
|---|---|---|
| Super Admin | `admin@scarlet.local` | `Admin@12345` |
| Office Manager / Lawyer ×3 / Accountant / Secretary / Receptionist / Viewer | `manager@scarlet.local`, `lawyer1@scarlet.local`, `lawyer2@scarlet.local`, `lawyer3@scarlet.local`, `accountant@scarlet.local`, `secretary@scarlet.local`, `reception@scarlet.local`, `viewer@scarlet.local` | `Demo@12345` |

## الاختبارات وفحص الجودة

```bash
php artisan test --compact
php scripts/check_relations.php
php scripts/check_withs.php
```

تغطي الاختبارات المصادقة، عزل المحامين وصلاحيات RBAC، سلامة القيود المزدوجة (التوازن، منع الترحيل المزدوج، منع تعديل المرحّل، العكس التصحيحي، الفترات المغلقة)، وسير عمل القضايا والجلسات.

## البنية والمستندات
- `docs/ARCHITECTURE.md` — البنية العامة، الخدمات، القواعد التجارية
- `docs/ERD.md` — مخطط الكيانات (Mermaid) وحصر الجداول الـ 44
- `routes/api.php` — جميع نقاط `/api/v1` (مصادقة Sanctum)
- `app/Http/Controllers/Api/ResourceRegistry.php` — مواصفات الموارد العامة (35 مورداً)، التحقق، الفلاتر، الـ eager loads
- `app/Services/AccountingService.php` — الترحيل المزدوج المركزي
- `app/Services/AccessService.php` — نطاق القضايا وعزل بيانات المحامين
- `app/Support/PdfSupport.php` — تضمين خط Tahoma العربي في PDF وطبعات HTML

## قواعد تجارية أساسية
- رمز القضية فريد (`PREFIX-YYYY-0001`) عبر `CodeGenerator` مع `lockForUpdate`؛ يمكن إدخال رمز صريح فريد.
- الجلسة تتطلب قضية؛ الجلسة المقترحة لا تُؤكّد تلقائياً.
- كل مبلغ مالي مرتبط بمرجع؛ القيود المرحّلة غير قابلة للتعديل وتُعكس بقيد تصحيحي فقط.
- يمنع حذف قضية لها قيود مالية أو مستندات؛ الحذف المنطقي (soft delete) مع مسار استعادة.
- فصل أتعاب المكتب عن مصروفات المحكمة عن تحصيلات الموكلين.
- العمليات الحساسة تُسجّل في `audit_logs`؛ عزل المحامين مفعل ما لم يملك المستخدم `cases.view_all`.

## التصدير والطباعة
- تقارير `/api/v1/reports/{report}?format=xlsx|csv|pdf` (14 تقريراً) مع تضمين الخط العربي.
- تصدير الموارد `/api/v1/{resource}?export=xlsx|csv`.
- طباعة محضر الجلسة `/api/v1/hearings/{id}/print`.
- تحميل المستندات بعد التحقق من الصلاحية `/api/v1/documents/{id}/download` (تُخزّن على القرص `private`).

## الجدولة والإشعارات
- `php artisan schedule:work` لتشغيل التذكيرات الدورية.
- `php artisan queue:work` لمعالجة الإشعارات والمهام في الخلفية (`QUEUE_CONNECTION=database`).

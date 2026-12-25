<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cases', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('court_case_number')->nullable()->index();
            $table->string('title')->index();
            $table->string('category')->nullable()->index();       // مدني، تجاري، أحوال شخصية، جنائي، عمالي...
            $table->string('type')->nullable()->index();           // دعوى، استئناف، تمييز، إلخ
            $table->string('litigation_degree')->nullable();       // درجة التقاضي
            $table->string('status')->default('new')->index();     // new, reviewing, litigating, postponed, reserved, judged, appealed, closed, archived, struck_out
            $table->date('opened_at')->nullable();
            $table->date('registered_at')->nullable();

            // Responsible staff
            $table->foreignId('lawyer_id')->constrained()->restrictOnDelete();
            $table->foreignId('secretary_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('associated_lawyers')->nullable();

            // Court
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->string('court_name')->nullable();
            $table->string('court_type')->nullable();
            $table->string('court_address')->nullable();
            $table->string('city')->nullable();
            $table->string('circuit')->nullable();
            $table->string('circuit_number')->nullable();
            $table->foreignId('judge_id')->nullable()->constrained()->nullOnDelete();
            $table->string('judge_name')->nullable();
            $table->string('court_president')->nullable();

            // Client
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('client_address')->nullable();
            $table->string('client_phone')->nullable();
            $table->string('client_email')->nullable();

            // Opposing parties (primary)
            $table->string('plaintiff_name')->nullable();
            $table->string('plaintiff_address')->nullable();
            $table->string('plaintiff_phone')->nullable();
            $table->string('defendant_name')->nullable();
            $table->string('defendant_address')->nullable();
            $table->string('defendant_phone')->nullable();
            $table->string('defendant_capacity')->nullable();

            // Legal details
            $table->string('legal_classification')->nullable();
            $table->text('subject')->nullable();
            $table->longText('facts')->nullable();
            $table->longText('claims')->nullable();
            $table->longText('defenses')->nullable();
            $table->string('article')->nullable();
            $table->string('article_number')->nullable();
            $table->string('law_name')->nullable();
            $table->string('law_year')->nullable();
            $table->longText('legal_text')->nullable();
            $table->text('legal_notes')->nullable();

            // Financial
            $table->decimal('registration_fee', 14, 2)->default(0);
            $table->decimal('court_fees', 14, 2)->default(0);
            $table->decimal('agreed_fee', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('remaining_amount', 14, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->date('due_date')->nullable();
            $table->text('financial_notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id', 'status']);
            $table->index(['lawyer_id', 'status']);
            $table->index(['court_id', 'status']);
        });

        Schema::create('case_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained()->cascadeOnDelete();
            $table->enum('side', ['plaintiff', 'defendant', 'third_party'])->default('plaintiff');
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('legal_capacity')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['case_id', 'side']);
        });

        Schema::create('case_lawyers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lawyer_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['responsible', 'associated'])->default('associated');
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->timestamps();
            $table->unique(['case_id', 'lawyer_id']);
            $table->index('lawyer_id');
        });

        Schema::create('case_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('case_id')->constrained()->restrictOnDelete();
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->string('court_name')->nullable();
            $table->string('judge_name')->nullable();
            $table->date('hearing_date');
            $table->time('hearing_time')->nullable();
            $table->foreignId('lawyer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->nullable();
            $table->string('location')->nullable();
            $table->string('attendance_status')->nullable(); // attended, absent_lawyer, absent_client
            $table->string('status')->default('upcoming')->index(); // upcoming, held, postponed, cancelled, absent_lawyer, absent_client
            $table->decimal('fee', 14, 2)->default(0);
            $table->decimal('expenses', 14, 2)->default(0);
            $table->text('outcome')->nullable();
            $table->longText('summary')->nullable();
            $table->longText('parties_statements')->nullable();
            $table->longText('lawyer_requests')->nullable();
            $table->longText('court_decision')->nullable();
            $table->boolean('postponed')->default(false);
            $table->string('postpone_reason')->nullable();
            $table->date('next_hearing_date')->nullable(); // suggested only, never auto-confirmed
            $table->time('next_hearing_time')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['hearing_date', 'hearing_time']);
            $table->index(['case_id', 'status']);
        });

        Schema::create('session_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('case_sessions')->cascadeOnDelete();
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->date('date')->nullable();
            $table->string('payment_method')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('judgments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained()->restrictOnDelete();
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->string('court_name')->nullable();
            $table->string('judge_name')->nullable();
            $table->date('judgment_date');
            $table->string('type')->nullable();
            $table->longText('operative_part')->nullable(); // منطوق الحكم
            $table->longText('reasons')->nullable();        // أسباب الحكم
            $table->string('result')->nullable();
            $table->boolean('is_final')->default(false);
            $table->date('received_at')->nullable();
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['case_id', 'judgment_date']);
        });

        Schema::create('appeals', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('case_id')->constrained()->restrictOnDelete();
            $table->foreignId('judgment_id')->nullable()->constrained()->nullOnDelete();
            $table->date('filed_at');
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->string('court_name')->nullable();
            $table->foreignId('lawyer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('appellant')->nullable();
            $table->string('respondent')->nullable();
            $table->longText('reasons')->nullable();
            $table->longText('requests')->nullable();
            $table->decimal('fees', 14, 2)->default(0);
            $table->date('legal_deadline')->nullable()->index();
            $table->date('hearing_date')->nullable();
            $table->string('result')->nullable();
            $table->longText('judgment_text')->nullable();
            $table->string('document_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['case_id', 'filed_at']);
        });

        Schema::create('legal_articles', function (Blueprint $table) {
            $table->id();
            $table->string('law_name');
            $table->string('law_year')->nullable();
            $table->string('article_number');
            $table->string('title')->nullable();
            $table->longText('text');
            $table->timestamps();
            $table->unique(['law_name', 'law_year', 'article_number']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type')->nullable();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('counterparty')->nullable();
            $table->date('contract_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable()->index();
            $table->decimal('value', 14, 2)->default(0);
            $table->longText('terms')->nullable();
            $table->foreignId('lawyer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('document_path')->nullable();
            $table->string('status')->default('active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('powers_of_attorney', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('official_number')->nullable()->index();
            $table->date('issue_date')->nullable();
            $table->string('issuing_authority')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->text('scope')->nullable();
            $table->foreignId('case_id')->nullable()->constrained()->nullOnDelete();
            $table->string('document_path')->nullable();
            $table->string('status')->default('active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('case_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lawyer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->string('priority')->default('medium')->index();
            $table->string('status')->default('new')->index();
            $table->string('document_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        foreach (['tasks', 'powers_of_attorney', 'contracts', 'legal_articles', 'appeals', 'judgments', 'session_expenses', 'case_sessions', 'case_lawyers', 'case_parties', 'cases'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

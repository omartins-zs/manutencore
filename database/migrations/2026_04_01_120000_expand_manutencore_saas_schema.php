<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('maintenance_type')->default('preventive');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'maintenance_type']);
            $table->index(['company_id', 'is_active']);
        });

        Schema::create('checklist_template_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('checklist_template_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_required')->default(true);
            $table->string('input_type')->default('checkbox');
            $table->timestamps();

            $table->index(['checklist_template_id', 'sort_order']);
        });

        Schema::create('corrective_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipments')->nullOnDelete();
            $table->foreignId('maintenance_order_id')->nullable()->constrained('maintenance_orders')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_name')->nullable();
            $table->string('requester_phone')->nullable();
            $table->text('issue_description');
            $table->string('impact_level')->default('medium');
            $table->string('status')->default('new');
            $table->timestamp('occurrence_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'impact_level']);
        });

        Schema::create('parts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->string('unit')->default('un');
            $table->decimal('current_stock', 12, 2)->default(0);
            $table->decimal('minimum_stock', 12, 2)->default(0);
            $table->decimal('average_cost', 12, 2)->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'name']);
            $table->index(['company_id', 'is_active']);
        });

        Schema::create('part_stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->string('movement_type');
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('related_order_id')->nullable()->constrained('maintenance_orders')->nullOnDelete();
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['company_id', 'movement_type']);
            $table->index(['company_id', 'part_id']);
        });

        Schema::create('maintenance_order_parts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('maintenance_order_id')->constrained('maintenance_orders')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('total_cost', 12, 2);
            $table->timestamps();

            $table->unique(['maintenance_order_id', 'part_id']);
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->string('slug')->nullable()->after('name');
            $table->string('segment')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('timezone');
            $table->index(['slug']);
            $table->index(['is_active']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('last_login_at')->nullable()->after('status');
        });

        Schema::table('equipment_categories', function (Blueprint $table): void {
            $table->string('color')->nullable()->after('description');
            $table->string('icon')->nullable()->after('color');
        });

        Schema::table('equipments', function (Blueprint $table): void {
            $table->string('serial_number')->nullable()->after('code');
            $table->string('brand')->nullable()->after('serial_number');
            $table->string('model')->nullable()->after('brand');
            $table->string('sector')->nullable()->after('location');
            $table->date('warranty_end_date')->nullable()->after('acquisition_date');
            $table->string('criticality_level')->default('medium')->after('status');
            $table->string('cost_center')->nullable()->after('criticality_level');
            $table->string('qr_code')->nullable()->after('cost_center');
            $table->index(['company_id', 'criticality_level']);
        });

        Schema::table('maintenance_plans', function (Blueprint $table): void {
            $table->foreignId('checklist_template_id')->nullable()->after('responsible_user_id')
                ->constrained('checklist_templates')
                ->nullOnDelete();
            $table->string('maintenance_type')->default('preventive')->after('name');
            $table->text('description')->nullable()->after('maintenance_type');
            $table->unsignedSmallInteger('frequency_interval')->default(1)->after('periodicity');
            $table->timestamp('last_run_at')->nullable()->after('next_due_at');
            $table->unsignedInteger('estimated_duration_minutes')->nullable()->after('last_run_at');
            $table->string('priority')->default('medium')->after('estimated_duration_minutes');
            $table->boolean('auto_generate_orders')->default(true)->after('priority');
            $table->index(['company_id', 'priority']);
        });

        Schema::table('maintenance_orders', function (Blueprint $table): void {
            $table->foreignId('corrective_request_id')->nullable()->after('maintenance_plan_id')
                ->constrained('corrective_requests')
                ->nullOnDelete();
            $table->foreignId('opened_by_user_id')->nullable()->after('assigned_user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('order_number')->nullable()->after('id');
            $table->string('title')->nullable()->after('order_number');
            $table->text('description')->nullable()->after('title');
            $table->string('maintenance_type')->default('preventive')->after('description');
            $table->string('priority')->default('medium')->after('maintenance_type');
            $table->timestamp('due_at')->nullable()->after('scheduled_at');
            $table->unsignedInteger('estimated_duration_minutes')->nullable()->after('completed_at');
            $table->unsignedInteger('actual_duration_minutes')->nullable()->after('estimated_duration_minutes');
            $table->unsignedInteger('downtime_minutes')->nullable()->after('actual_duration_minutes');
            $table->decimal('labor_cost', 12, 2)->nullable()->after('downtime_minutes');
            $table->decimal('parts_cost', 12, 2)->default(0)->after('labor_cost');
            $table->decimal('external_service_cost', 12, 2)->default(0)->after('parts_cost');
            $table->decimal('total_cost', 12, 2)->default(0)->after('external_service_cost');
            $table->string('cost_center')->nullable()->after('total_cost');
            $table->text('resolution_summary')->nullable()->after('observations');
            $table->timestamp('sla_response_deadline_at')->nullable()->after('resolution_summary');
            $table->timestamp('sla_resolution_deadline_at')->nullable()->after('sla_response_deadline_at');
            $table->timestamp('first_response_at')->nullable()->after('sla_resolution_deadline_at');
            $table->index(['company_id', 'due_at']);
            $table->index(['company_id', 'priority']);
        });

        Schema::table('maintenance_checklist_items', function (Blueprint $table): void {
            $table->foreignId('checklist_template_item_id')->nullable()->after('maintenance_order_id')
                ->constrained('checklist_template_items')
                ->nullOnDelete();
            $table->string('input_type')->default('checkbox')->after('item');
            $table->text('response_value')->nullable()->after('notes');
        });

        Schema::table('maintenance_attachments', function (Blueprint $table): void {
            $table->foreignId('maintenance_plan_id')->nullable()->after('maintenance_order_id')
                ->constrained('maintenance_plans')
                ->nullOnDelete();
            $table->string('original_name')->nullable()->after('file_name');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_attachments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('maintenance_plan_id');
            $table->dropColumn('original_name');
        });

        Schema::table('maintenance_checklist_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('checklist_template_item_id');
            $table->dropColumn(['input_type', 'response_value']);
        });

        Schema::table('maintenance_orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('corrective_request_id');
            $table->dropConstrainedForeignId('opened_by_user_id');
            $table->dropColumn([
                'order_number',
                'title',
                'description',
                'maintenance_type',
                'priority',
                'due_at',
                'estimated_duration_minutes',
                'actual_duration_minutes',
                'downtime_minutes',
                'labor_cost',
                'parts_cost',
                'external_service_cost',
                'total_cost',
                'cost_center',
                'resolution_summary',
                'sla_response_deadline_at',
                'sla_resolution_deadline_at',
                'first_response_at',
            ]);
        });

        Schema::table('maintenance_plans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('checklist_template_id');
            $table->dropColumn([
                'maintenance_type',
                'description',
                'frequency_interval',
                'last_run_at',
                'estimated_duration_minutes',
                'priority',
                'auto_generate_orders',
            ]);
        });

        Schema::table('equipments', function (Blueprint $table): void {
            $table->dropColumn([
                'serial_number',
                'brand',
                'model',
                'sector',
                'warranty_end_date',
                'criticality_level',
                'cost_center',
                'qr_code',
            ]);
        });

        Schema::table('equipment_categories', function (Blueprint $table): void {
            $table->dropColumn(['color', 'icon']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('last_login_at');
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn(['slug', 'segment', 'is_active']);
        });

        Schema::dropIfExists('maintenance_order_parts');
        Schema::dropIfExists('part_stock_movements');
        Schema::dropIfExists('parts');
        Schema::dropIfExists('corrective_requests');
        Schema::dropIfExists('checklist_template_items');
        Schema::dropIfExists('checklist_templates');
    }
};

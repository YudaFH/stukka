<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('event_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheduled_event_id')->nullable()->constrained('scheduled_events')->nullOnDelete();
            $table->enum('type', ['quotation', 'invoice'])->default('quotation');
            $table->string('document_number')->unique();
            $table->date('document_date');
            $table->string('company_name');
            $table->string('pic_name')->nullable();
            $table->string('event_name');
            $table->string('loading_date_gr')->nullable();
            $table->string('show_day')->nullable();
            $table->string('location')->nullable();

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('ppn_percent', 5, 2)->default(0);
            $table->decimal('ppn_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('dp_amount', 15, 2)->default(0);

            $table->enum('status', ['draft', 'sent', 'approved', 'paid', 'cancelled'])->default('draft');
            $table->text('notes_terms')->nullable();

            $table->string('bank_name')->nullable()->default('BCA');
            $table->string('bank_account_name')->nullable()->default('Sultan Syarief');
            $table->string('bank_account_number')->nullable()->default('4910469326');

            $table->string('city')->default('Jakarta');
            $table->string('signer_name')->default('Sultan Syarief');
            $table->string('signer_role')->default('Project Manager');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('event_document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_document_id')->constrained('event_documents')->cascadeOnDelete();
            $table->integer('sort_order')->default(0);
            $table->enum('row_type', ['category', 'item', 'subitem'])->default('item');
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->string('unit')->nullable()->default('Paket');
            $table->decimal('duration', 10, 2)->default(1);
            $table->string('duration_unit')->nullable()->default('Hari');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->boolean('is_included')->default(false);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_document_items');
        Schema::dropIfExists('event_documents');
    }
};

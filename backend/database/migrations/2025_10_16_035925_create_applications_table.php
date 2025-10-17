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
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bulk_id')->nullable()->constrained('bulk_submissions');
            $table->foreignId('partner_id')->constrained('partners');
            $table->string('applicant_name', 150);
            $table->string('applicant_email', 150);
            $table->enum('status', ['new', 'verified', 'rejected', 'approved']);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index('bulk_id', 'idx_app_bulk_id');
            $table->index('partner_id', 'idx_app_partner_id');
            $table->index('status', 'idx_app_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};

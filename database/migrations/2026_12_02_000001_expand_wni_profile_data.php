<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            // Kolom sensitif memakai TEXT karena hasil enkripsi lebih panjang dari data asli.
            $table->text('nik')->nullable();
            $table->string('nik_hash', 64)->nullable()->unique();
            $table->string('birth_place', 150)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('passport_number')->nullable();
            $table->string('passport_number_hash', 64)->nullable()->unique();
            $table->date('passport_issue_date')->nullable();
            $table->date('passport_expiry_date')->nullable();
            $table->string('country', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('institution', 255)->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 40)->nullable();
            $table->text('emergency_contact_address')->nullable();
            $table->string('passport_document_path')->nullable();
            $table->string('passport_document_name')->nullable();
            $table->string('visa_document_name')->nullable();
            $table->json('tags')->nullable();
            $table->index('visa_end_date');
            $table->index('passport_expiry_date');
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropUnique(['nik_hash']);
            $table->dropUnique(['passport_number_hash']);
            $table->dropIndex(['visa_end_date']);
            $table->dropIndex(['passport_expiry_date']);
            $table->dropColumn([
                'nik', 'nik_hash', 'birth_place', 'birth_date',
                'passport_number', 'passport_number_hash', 'passport_issue_date', 'passport_expiry_date',
                'country', 'address', 'phone', 'institution',
                'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_address',
                'passport_document_path', 'passport_document_name', 'visa_document_name', 'tags',
            ]);
        });
    }
};

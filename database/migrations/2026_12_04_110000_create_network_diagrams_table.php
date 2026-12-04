<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ผังเครือข่ายของแต่ละหน่วย (รูป jpg/png หรือ pdf) — ไฟล์เก็บใน storage/app/network-diagrams (ไม่เปิดสาธารณะ)
 * เปิดดูผ่าน route ที่ตรวจสิทธิ์เท่านั้น
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_diagrams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id')->index();
            $table->string('note', 500)->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_diagrams');
    }
};

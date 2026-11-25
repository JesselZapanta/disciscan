<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->timestamp('last_scanned_at')->nullable()->index();
            $table->string('last_log_type')->nullable();
        });

        Schema::table('student_time_logs', function (Blueprint $table) {
            $table->index(['student_id', 'time']);
        });

        DB::table('students')->chunkById(100, function ($students): void {
            foreach ($students as $student) {
                $latest = DB::table('student_time_logs')
                    ->where('student_id', $student->id)
                    ->orderByDesc('time')
                    ->orderByDesc('id')
                    ->first(['time', 'type']);

                if ($latest !== null) {
                    DB::table('students')->where('id', $student->id)->update([
                        'last_scanned_at' => $latest->time,
                        'last_log_type' => $latest->type,
                    ]);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_time_logs', function (Blueprint $table) {
            $table->dropIndex(['student_id', 'time']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['last_scanned_at']);
            $table->dropColumn(['last_scanned_at', 'last_log_type']);
        });
    }
};

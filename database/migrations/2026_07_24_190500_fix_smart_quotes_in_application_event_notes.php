<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Replace curly/smart quotes (U+201C, U+201D) that were previously
     * hard-coded into the "Added to tracker as ..." timeline note with
     * plain straight quotes, so existing rows match the fixed source string.
     */
    public function up(): void
    {
        $openSmart = "\u{201C}";
        $closeSmart = "\u{201D}";

        DB::table('application_events')
            ->where('note', 'like', '%'.$openSmart.'%')
            ->orWhere('note', 'like', '%'.$closeSmart.'%')
            ->orderBy('id')
            ->each(function ($event) use ($openSmart, $closeSmart) {
                $fixed = str_replace([$openSmart, $closeSmart], '"', $event->note);

                DB::table('application_events')
                    ->where('id', $event->id)
                    ->update(['note' => $fixed]);
            });
    }

    /**
     * This is a data-cleanup migration; the straight-quote text is strictly
     * more correct, so there is nothing meaningful to revert to.
     */
    public function down(): void
    {
        //
    }
};

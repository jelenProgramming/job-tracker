<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The "Added to tracker as ..." note used to be written with curly quotes (U+201C, U+201D).
// The code writes straight quotes now, this fixes the rows that were already saved.
return new class extends Migration
{
    public function up(): void
    {
        $events = DB::table('application_events')
            ->where('note', 'like', '%'."\u{201C}".'%')
            ->orWhere('note', 'like', '%'."\u{201D}".'%')
            ->get();

        foreach ($events as $event) {
            $fixed = str_replace(["\u{201C}", "\u{201D}"], '"', $event->note);
            DB::table('application_events')->where('id', $event->id)->update(['note' => $fixed]);
        }
    }

    public function down(): void
    {
        // nothing to undo, straight quotes are what we want
    }
};

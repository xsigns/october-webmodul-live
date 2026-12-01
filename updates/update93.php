<?php

namespace Xsigns\Fewo\Updates;

use Illuminate\Support\Facades\DB;
use October\Rain\Database\Updates\Migration;
use Schema;

class Update93 extends Migration
{
    public function up()
    {
        Schema::table('xsigns_fewo_buchung', function ($table) {
            if (!Schema::hasColumn('xsigns_fewo_buchung', 'pay_owner')) {
                $table->string('pay_owner', 64)->nullable()->index();
            }
            if (!Schema::hasColumn('xsigns_fewo_buchung', 'pay_started_at')) {
                $table->dateTime('pay_started_at')->nullable();
            }
        });

        // Existing checkouts may already be submitted in an open browser tab.
        // Their outcome must be reconciled, never guessed from their age.
        // Replays only protect legacy rows: preserve existing start times and
        // leave new, session-owned checkouts available for their first submission.
        DB::table('xsigns_fewo_buchung')->where('vtyp', 'Z')
            ->whereNull('pay_owner')->whereNull('pay_started_at')
            ->whereNotNull('pay_id')->where('pay_id', '<>', '')
            ->update(['pay_started_at' => date('Y-m-d H:i:s')]);
    }

    public function down()
    {
        Schema::table('xsigns_fewo_buchung', function ($table) {
            $table->dropIndex(['pay_owner']);
            $table->dropColumn(['pay_owner', 'pay_started_at']);
        });
    }
}

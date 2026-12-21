<?php

namespace Xsigns\Fewo\Updates;

use October\Rain\Database\Updates\Migration;
use Illuminate\Support\Facades\Schema;

class Update94 extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('xsigns_fewo_buchung', 'submission_key')) {
            Schema::table('xsigns_fewo_buchung', static function ($table) {
                $table->string('submission_key', 64)->nullable()->unique();
            });
        }
    }

    public function down()
    {
        Schema::table('xsigns_fewo_buchung', static function ($table) {
            $table->dropUnique(['submission_key']);
            $table->dropColumn('submission_key');
        });
    }
}

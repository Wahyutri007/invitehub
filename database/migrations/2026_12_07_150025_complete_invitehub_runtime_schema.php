<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $previous = schema_write_allowed();
        set_schema_write_allowed(true);
        try {
            ensure_wedding_template_design_schema();
            ensure_payout_schema();
            upgrade_mark_applied('v4.9.1-template-design-fidelity');
            upgrade_mark_applied('v6.8-payout-disbursement');
        } finally {
            set_schema_write_allowed($previous);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Runtime tables can contain existing financial and invitation data. Restore a database backup to downgrade this migration.');
    }
};

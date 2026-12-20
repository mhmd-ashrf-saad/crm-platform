<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Drops the sijilna.com hyperlink from the admin footer credit (operator request 2026-12-20).
 *
 * The footer renders a STORED setting (`general.settings.footer.label`, through
 * `core()->getConfigData()` and `core()->sanitizeHtml()`), so changing the code default
 * (`Sijilna\Brand\Brand::FOOTER_CREDIT`, the provider fallback and the `core_config.php`
 * default) cannot touch a row an existing installation already holds. This statement brings
 * a row that still holds one of the shipped linked credits to the plain wording.
 *
 * Matching, and what makes a second run a no-op:
 *
 * - Only the exact value the repository stored is rewritten, so the comparison is byte-for-byte
 *   against `core()->sanitizeHtml()` of the shipped source string (which is what
 *   `CoreConfigRepository` applies on the way in: `rel="noreferrer noopener"` and normalised
 *   inline styles). Both the Arabic and the English shipped forms are recognised, each mapped to
 *   its own plain wording.
 * - A row an operator customised does not match and is never rewritten: anything that is not one
 *   of the two shipped linked strings is left exactly as it is. A row that is absent needs no
 *   write — the config default is plain text now.
 * - After the first run every rewritten row equals its target plain string, so nothing matches
 *   again. `down()` reverses the same pairs, so both directions are clean and idempotent.
 *
 * UPDATE only: no DDL, no deletes, no inserts, no raw SQL, no string interpolation.
 */
return new class extends Migration
{
    /**
     * The footer's configuration key.
     */
    protected const FOOTER_CODE = 'general.settings.footer.label';

    /**
     * The plain footer credits this product ships after this migration: the Arabic wording the
     * login page already reads, and its English counterpart for the `core_config.php` default.
     */
    protected const PLAIN_AR = 'مدعوم من Sijilna.';

    protected const PLAIN_EN = 'Powered by Sijilna.';

    /**
     * The shipped credits carrying the sijilna.com hyperlink. Repeated here rather than read from
     * `Sijilna\Brand\Brand` because a migration has to keep working after that class moves, is
     * renamed or is no longer loaded in a console context; the constant and these strings are kept
     * in step by hand.
     */
    protected const LINKED_AR = 'مدعوم من <span style="color: rgb(11, 60, 93);"><a href="https://sijilna.com" target="_blank">Sijilna</a></span>.';

    protected const LINKED_EN = 'Powered by <span style="color: rgb(11, 60, 93);"><a href="https://sijilna.com" target="_blank">Sijilna</a></span>.';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->rewriteFooter(false);
    }

    /**
     * Reverse the migrations.
     *
     * Restores the shipped linked credit for a row that still holds the plain wording this
     * migration wrote. Like the 2026_11_05 migration's reverse direction, a plain row typed by
     * hand afterwards reads the same and is restored too; there is no record of which was which.
     */
    public function down(): void
    {
        $this->rewriteFooter(true);
    }

    /**
     * Move every shipped credit between the linked and the plain wording, forward or back.
     */
    protected function rewriteFooter(bool $reverse): void
    {
        foreach ([
            [self::LINKED_AR, self::PLAIN_AR],
            [self::LINKED_EN, self::PLAIN_EN],
        ] as [$linked, $plain]) {
            $from = core()->sanitizeHtml($reverse ? $plain : $linked);

            $to = core()->sanitizeHtml($reverse ? $linked : $plain);

            if ($from === '' || $to === '' || $from === $to) {
                continue;
            }

            DB::table('core_config')
                ->where('code', self::FOOTER_CODE)
                ->where('value', $from)
                ->update(['value' => $to]);
        }
    }
};

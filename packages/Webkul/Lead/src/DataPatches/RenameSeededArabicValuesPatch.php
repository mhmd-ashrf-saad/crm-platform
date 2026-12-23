<?php

namespace Webkul\Lead\DataPatches;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\Core\DataPatch\DataPatch;

class RenameSeededArabicValuesPatch implements DataPatch
{
    public const KEY = 'lead.rename-seeded-arabic-values';

    protected const LOCALE_SETTING = 'general.general.locale_settings.locale';

    // Stages match by stable code; sources, types and pipelines match English seed names (no code).
    protected const STAGE_NAMES = [
        'new' => ['New', 'جديد'],
        'follow-up' => ['Follow Up', 'متابعة'],
        'prospect' => ['Prospect', 'عميل محتمل'],
        'negotiation' => ['Negotiation', 'مفاوضات'],
        'won' => ['Won', 'مكتسب'],
        'lost' => ['Lost', 'مفقود'],
    ];

    protected const SOURCE_NAMES = [
        'Email' => 'البريد الإلكتروني',
        'Web' => 'ويب',
        'Web Form' => 'نموذج ويب',
        'Phone' => 'الهاتف',
        'Direct' => 'مباشر',
    ];

    protected const TYPE_NAMES = [
        'New Business' => 'عمل جديد',
        'Existing Business' => 'عمل قائم',
    ];

    protected const PIPELINE_NAMES = [
        'Default Pipeline' => 'مسار المبيعات الافتراضي',
    ];

    public function key(): string
    {
        return self::KEY;
    }

    public function apply(): void
    {
        if (! $this->isArabicInstall()) {
            return;
        }

        foreach (self::STAGE_NAMES as $code => [, $arabic]) {
            $this->renameStage($code, $arabic);
        }

        foreach ([
            'lead_sources' => self::SOURCE_NAMES,
            'lead_types' => self::TYPE_NAMES,
            'lead_pipelines' => self::PIPELINE_NAMES,
        ] as $table => $names) {
            foreach ($names as $english => $arabic) {
                $this->rename($table, $english, $arabic);
            }
        }
    }

    public function revert(): void
    {
        foreach (self::STAGE_NAMES as $code => [$english]) {
            $this->renameStage($code, $english);
        }

        foreach ([
            'lead_sources' => self::SOURCE_NAMES,
            'lead_types' => self::TYPE_NAMES,
            'lead_pipelines' => self::PIPELINE_NAMES,
        ] as $table => $names) {
            foreach ($names as $english => $arabic) {
                $this->rename($table, $arabic, $english);
            }
        }
    }

    // Arabic admin only: an en install keeps its locale-seeded English values, even on --force.
    protected function isArabicInstall(): bool
    {
        $locale = null;

        if (Schema::hasTable('core_config')) {
            $locale = DB::table('core_config')
                ->where('code', self::LOCALE_SETTING)
                ->value('value');
        }

        $locale = is_string($locale) && $locale !== '' ? $locale : config('app.locale');

        return is_string($locale) && str_starts_with($locale, 'ar');
    }

    protected function renameStage(string $code, string $target): void
    {
        DB::table('lead_pipeline_stages')
            ->where('code', $code)
            ->where(fn ($query) => $query->whereNull('name')->orWhere('name', '<>', $target))
            ->update(['name' => $target]);
    }

    protected function rename(string $table, string $from, string $to): void
    {
        if (DB::table($table)->where('name', $to)->exists()) {
            return;
        }

        DB::table($table)->where('name', $from)->update(['name' => $to]);
    }
}

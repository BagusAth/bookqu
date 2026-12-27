<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BQ-196 (D-036): the landing page keeps a draft and a published design. The former columns stay for one release, so
 * the previous release still works after a rollback (ADR-0015).
 */
return new class extends Migration
{
    /** Former template => the new template closest to it. */
    private const TEMPLATES = ['modern' => 'arena', 'creative' => 'bingkai', 'clinic' => 'teduh'];

    /** Former section => new section. */
    private const SECTIONS = ['tentang' => 'about', 'layanan' => 'services', 'kontak' => 'location'];

    public function up(): void
    {
        Schema::table('tenant_landing_pages', function (Blueprint $table): void {
            $table->json('draft')->nullable()->after('banner_asset_id');
            $table->json('published')->nullable()->after('draft');
            $table->unsignedInteger('revision')->default(0)->after('published');
        });

        DB::table('tenant_landing_pages')->orderBy('id')->each(function (object $row): void {
            $design = json_encode($this->design($row), JSON_THROW_ON_ERROR);
            DB::table('tenant_landing_pages')->where('id', $row->id)->update([
                'draft' => $design,
                'published' => $row->published_at !== null ? $design : null,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('tenant_landing_pages', function (Blueprint $table): void {
            $table->dropColumn(['draft', 'published', 'revision']);
        });
    }

    /** @return array<string, mixed> */
    private function design(object $row): array
    {
        $chosen = json_decode((string) $row->sections, true);
        $chosen = is_array($chosen) ? $chosen : [];
        $sections = [[
            'type' => 'hero',
            'visible' => true,
            'content' => [
                'title' => mb_substr((string) $row->headline, 0, 60),
                'images' => $row->banner_asset_id === null ? [] : [(int) $row->banner_asset_id],
            ],
        ]];
        foreach (self::SECTIONS as $former => $type) {
            $sections[] = ['type' => $type, 'visible' => in_array($former, $chosen, true)];
        }
        // Parts the owner never chose stay hidden until the owner turns them on.
        foreach (['steps', 'gallery', 'hours', 'reviews', 'team', 'promo', 'faq'] as $type) {
            $sections[] = ['type' => $type, 'visible' => false];
        }
        $sections[] = ['type' => 'closing', 'visible' => true];

        return ['version' => 1, 'template' => self::TEMPLATES[$row->template] ?? 'arena', 'sections' => $sections];
    }
};

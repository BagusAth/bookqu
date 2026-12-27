<?php

namespace Tests\Guardrails;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** One way to write prices, dates, messages and file names (.ai/rules/frontend.md, "User text"). */
class ConsistencyRulesTest extends TestCase
{
    /** @return array<string, array{0: list<string>, 1: string}> */
    public static function rules(): array
    {
        $screens = ['app', 'resources/views', 'resources/js', 'lang'];

        return [
            'prices have no space after Rp' => [$screens, '/\bRp (?=[\d\'"{$])/'],
            'dates have no leading zero' => [$screens, "/translatedFormat\('[^']*\bd [MF]/"],
            'times use a dot in displayed dates' => [$screens, "/translatedFormat\('[^']*H:i/"],
            'success messages end calmly' => [['app'], "/with\('(?:sukses|success|status|info)',[^;]*(?:\bberhasil di|![\"'])/"],
            'one word for link' => [$screens, '/\btautan\b/i'],
            'one word for password' => [['resources/views', 'lang/id'], '/>[^<{]*\bpassword\b/i'],
            'date filters can use an index (DateIs)' => [['app'], '/[wW]here(?:Date|Month|Year|Day)\(/'],
            'views have English file references' => [['app', 'resources/views'], "/(?:view|@include|@extends)\('[\w.-]*(?:beranda|layanan|kalender|pelanggan|laporan|ulasan|program-)/"],
        ];
    }

    /** @param list<string> $folders */
    #[DataProvider('rules')]
    public function test_the_same_thing_is_written_the_same_way(array $folders, string $pattern): void
    {
        $root = dirname(__DIR__, 2).'/';
        $found = [];

        foreach ($folders as $folder) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.$folder, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                foreach (preg_match('/\.(php|js|json)$/', $file->getFilename()) ? (array) file($file->getPathname()) : [] as $number => $line) {
                    if (preg_match('/^\s*(?:\*|\/\/|\/\*|\{\{--)/', (string) $line) !== 1 && preg_match($pattern, (string) $line) === 1) {
                        $found[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root))).':'.($number + 1);
                    }
                }
            }
        }

        $this->assertSame([], $found);
    }
}

<?php

namespace Minio\Tests\Unit;

use Minio\Services\Pages\PageImportReader;
use Minio\Services\Pages\PageImportRow;
use PHPUnit\Framework\TestCase;

class PageImportReaderTest extends TestCase
{
    public function test_csv_with_semicolons_and_bom_becomes_rows_for_the_given_locale(): void
    {
        $csv = "\xEF\xBB\xBFtitle;slug;parent_path\nTeam;team;about\n";

        $rows = (new PageImportReader)->read($csv, 'csv', 'it');

        $this->assertCount(1, $rows);
        $this->assertSame(['it' => 'Team'], $rows[0]->title);
        $this->assertSame('about', $rows[0]->parentPath);
        $this->assertSame('about/team', $rows[0]->path);
    }

    public function test_invalid_files_are_rejected(): void
    {
        $reader = new PageImportReader;

        $this->assertNull($reader->read('not json', 'json', 'en'));
        $this->assertNull($reader->read("foo,bar\n1,2", 'csv', 'en'));
    }

    public function test_rows_without_title_or_slug_are_dropped(): void
    {
        $rows = (new PageImportReader)->read(json_encode(['pages' => [['title' => ['en' => 'A']], ['title' => ['en' => 'B'], 'slug' => ['en' => 'b']]]]), 'json', 'en');

        $this->assertCount(1, $rows);
        $this->assertInstanceOf(PageImportRow::class, $rows[0]);
    }

    public function test_parents_sort_before_children(): void
    {
        $parent = PageImportRow::fromArray(['path' => 'a', 'title' => ['en' => 'A'], 'slug' => ['en' => 'a']]);
        $child = PageImportRow::fromArray(['path' => 'a/b', 'title' => ['en' => 'B'], 'slug' => ['en' => 'b']]);

        $this->assertLessThan($child->depth(), $parent->depth());
    }
}

<?php

namespace Minio\Tests\Feature;

use Minio\Enums\ContentMode;
use Minio\Models\Page;
use Minio\Services\Content\ContentModes;
use Minio\Services\Content\ContentStrategy;
use Minio\Tests\TestCase;

class ContentModesTest extends TestCase
{
    public function test_only_the_active_mode_is_exposed(): void
    {
        $page = new Page(['content' => ['mode' => 'builder', 'blocks' => [], 'builder' => ['en' => ['html' => '<b>hi</b>', 'css' => '']]]]);

        $content = app(ContentModes::class)->toApi($page, 'en');

        $this->assertSame('builder', $content['mode']);
        $this->assertSame('<b>hi</b>', $content['builder']['html']);
        $this->assertNull($content['blocks']);
    }

    public function test_unknown_modes_fall_back_to_blocks(): void
    {
        $page = new Page(['content' => ['mode' => 'nonsense']]);

        $this->assertSame('blocks', app(ContentModes::class)->toApi($page, 'en')['mode']);
        $this->assertNull(app(ContentModes::class)->toApi($page, 'en')['builder']);
    }

    public function test_a_new_strategy_can_replace_a_mode_without_touching_the_model(): void
    {
        $modes = new ContentModes;
        $modes->register(new class implements ContentStrategy
        {
            public function mode(): ContentMode
            {
                return ContentMode::Blocks;
            }

            public function toApi(Page $page, string $locale): string
            {
                return 'custom';
            }
        });

        $this->assertSame('custom', $modes->toApi(new Page, 'en')['blocks']);
    }
}

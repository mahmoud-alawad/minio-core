<?php

namespace Minio\Tests\Unit\Services;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Minio\Facades\Cms;
use Minio\Services\CollectionViewResolver;
use Minio\Tests\TestCase;
use UnexpectedValueException;

class CollectionViewResolverTest extends TestCase
{
    public function test_it_resolves_the_collection_action_view_when_it_exists(): void
    {
        $views = $this->createMock(ViewFactory::class);
        $views->expects($this->once())
            ->method('exists')
            ->with('collections.pages.show')
            ->willReturn(true);

        Cms::shouldReceive('applyFilters')
            ->twice()
            ->andReturnUsing(fn (string $hook, mixed $view) => $view);

        $resolver = new CollectionViewResolver($views);

        $this->assertSame(
            'collections.pages.show',
            $resolver->resolve('pages', 'show', 'site.show'),
        );
    }

    public function test_it_uses_the_legacy_fallback_when_the_collection_view_is_missing(): void
    {
        $views = $this->createMock(ViewFactory::class);
        $views->expects($this->once())
            ->method('exists')
            ->with('collections.pages.show')
            ->willReturn(false);

        Cms::shouldReceive('applyFilters')
            ->twice()
            ->andReturnUsing(fn (string $hook, mixed $view) => $view);

        $resolver = new CollectionViewResolver($views);

        $this->assertSame('site.show', $resolver->resolve('pages', 'show', 'site.show'));
    }

    public function test_it_rejects_invalid_collection_keys(): void
    {
        $views = $this->createMock(ViewFactory::class);
        $views->expects($this->never())->method('exists');

        $this->expectException(UnexpectedValueException::class);

        (new CollectionViewResolver($views))->resolve('../pages', 'show', 'site.show');
    }
}

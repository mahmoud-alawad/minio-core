<?php

namespace Minio\Tests\Unit;

use Illuminate\Container\Container;
use InvalidArgumentException;
use Minio\Hooks\HookManager;
use PHPUnit\Framework\TestCase;

class HookManagerTest extends TestCase
{
    private function manager(?\Closure $enabled = null): HookManager
    {
        return new HookManager(new Container, $enabled);
    }

    public function test_value_is_returned_untouched_when_no_filter_is_registered(): void
    {
        $value = ['title' => 'Home'];

        $this->assertSame($value, $this->manager()->applyFilters('page.saving', $value));
    }

    public function test_filter_can_modify_the_value(): void
    {
        $hooks = $this->manager();

        $hooks->filter('page.saving', function (array $data) {
            $data['robots'] = 'noindex,follow';

            return $data;
        });

        $this->assertSame(
            ['title' => 'Home', 'robots' => 'noindex,follow'],
            $hooks->applyFilters('page.saving', ['title' => 'Home']),
        );
    }

    public function test_context_arguments_are_passed_after_the_value(): void
    {
        $hooks = $this->manager();
        $received = null;

        $hooks->filter('x', function ($value, ...$context) use (&$received) {
            $received = $context;

            return $value;
        });

        $hooks->applyFilters('x', 'v', 'a', 42);

        $this->assertSame(['a', 42], $received);
    }

    public function test_callbacks_run_by_ascending_priority_then_registration_order(): void
    {
        $hooks = $this->manager();

        $hooks->filter('order', fn (string $v) => $v.'-late', 20);
        $hooks->filter('order', fn (string $v) => $v.'-first', 5);
        $hooks->filter('order', fn (string $v) => $v.'-a'); // default 10
        $hooks->filter('order', fn (string $v) => $v.'-b'); // default 10

        $this->assertSame('x-first-a-b-late', $hooks->applyFilters('order', 'x'));
    }

    public function test_each_callback_receives_the_previous_result(): void
    {
        $hooks = $this->manager();

        $hooks->filter('n', fn (int $v) => $v + 1);
        $hooks->filter('n', fn (int $v) => $v * 10);

        $this->assertSame(20, $hooks->applyFilters('n', 1));
    }

    public function test_invokable_class_name_is_resolved_from_the_container(): void
    {
        $hooks = $this->manager();

        $hooks->filter('suffix', SuffixFilter::class);

        $this->assertSame('title!', $hooks->applyFilters('suffix', 'title'));
    }

    public function test_array_and_string_callables_are_supported(): void
    {
        $hooks = $this->manager();

        $hooks->filter('case', 'strtoupper');
        $hooks->filter('case', [new SuffixFilter, '__invoke']);

        $this->assertSame('ABC!', $hooks->applyFilters('case', 'abc'));
    }

    public function test_registering_something_that_cannot_be_invoked_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->manager()->filter('bad', 'Not\\A\\Real\\Class');
    }

    public function test_an_exception_thrown_by_a_callback_propagates(): void
    {
        $hooks = $this->manager();

        $hooks->filter('veto', function () {
            throw new \DomainException('vetoed');
        });

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('vetoed');

        $hooks->applyFilters('veto', 'value');
    }

    public function test_has_filter_reports_registration(): void
    {
        $hooks = $this->manager();

        $this->assertFalse($hooks->hasFilter('h'));

        $hooks->filter('h', fn ($v) => $v);

        $this->assertTrue($hooks->hasFilter('h'));
    }

    public function test_remove_filter_removes_a_specific_callback(): void
    {
        $hooks = $this->manager();
        $keep = fn (string $v) => $v.'K';
        $drop = fn (string $v) => $v.'D';

        $hooks->filter('r', $keep);
        $hooks->filter('r', $drop);

        $this->assertTrue($hooks->removeFilter('r', $drop));
        $this->assertSame('K', $hooks->applyFilters('r', ''));
        $this->assertFalse($hooks->removeFilter('r', $drop));
    }

    public function test_remove_filter_without_callback_clears_the_hook_or_one_priority(): void
    {
        $hooks = $this->manager();

        $hooks->filter('r', fn (string $v) => $v.'1', 1);
        $hooks->filter('r', fn (string $v) => $v.'2', 2);

        $this->assertTrue($hooks->removeFilter('r', null, 1));
        $this->assertSame('2', $hooks->applyFilters('r', ''));

        $this->assertTrue($hooks->removeFilter('r'));
        $this->assertFalse($hooks->hasFilter('r'));
    }

    public function test_flush_clears_one_hook_or_all(): void
    {
        $hooks = $this->manager();

        $hooks->filter('a', fn ($v) => $v);
        $hooks->filter('b', fn ($v) => $v);

        $hooks->flush('a');
        $this->assertFalse($hooks->hasFilter('a'));
        $this->assertTrue($hooks->hasFilter('b'));

        $hooks->flush();
        $this->assertFalse($hooks->hasFilter('b'));
    }

    public function test_disabled_manager_returns_the_value_untouched(): void
    {
        $enabled = true;
        $hooks = $this->manager(function () use (&$enabled) {
            return $enabled;
        });

        $hooks->filter('off', fn (string $v) => $v.'!');

        $this->assertSame('x!', $hooks->applyFilters('off', 'x'));

        $enabled = false;

        $this->assertSame('x', $hooks->applyFilters('off', 'x'));
    }

    public function test_a_callback_can_register_another_filter_without_breaking_the_current_pass(): void
    {
        $hooks = $this->manager();

        $hooks->filter('late', function (string $v) use ($hooks) {
            $hooks->filter('late', fn (string $v) => $v.'+added');

            return $v.'+first';
        });

        // The filter added mid-run only applies from the next pass.
        $this->assertSame('x+first', $hooks->applyFilters('late', 'x'));

        // Second pass: "first" (which registers yet another filter, applied
        // only from the third pass on), then the one added during pass one.
        $this->assertSame('x+first+added', $hooks->applyFilters('late', 'x'));
    }
}

class SuffixFilter
{
    public function __invoke(string $value): string
    {
        return $value.'!';
    }
}

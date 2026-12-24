<?php

namespace Minio\Hooks;

use Closure;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Registry of "filters": extension points where the CMS passes a value
 * through every registered callback so that host applications and other
 * packages can inspect or change it before the CMS continues.
 *
 * Filters are the counterpart of Laravel events. Use an event when you only
 * need to be told that something happened (listeners cannot change the
 * outcome); use a filter when the CMS must wait for the answer — e.g. to let
 * an extension modify the data about to be saved.
 *
 *   Cms::filter('page.saving', function (array $data, $context) {
 *       $data['robots'] ??= 'index,follow';
 *
 *       return $data;
 *   });
 *
 * Rules:
 *
 *   - A callback receives the current value first, then any context
 *     arguments the CMS passes. It MUST return the (possibly modified)
 *     value, which is handed to the next callback.
 *   - Callbacks run by ascending priority (default 10); callbacks sharing a
 *     priority run in registration order.
 *   - Callbacks may be closures, any PHP callable, or the class name of an
 *     invokable class, which is resolved from the container when it runs.
 *   - Exceptions are not swallowed: a callback that throws aborts the
 *     operation that applied the filter. That is the supported way to veto.
 */
class HookManager
{
    public const DEFAULT_PRIORITY = 10;

    /**
     * @var array<string, array<int, list<callable|string>>>
     */
    private array $filters = [];

    /**
     * @param  (Closure(): bool)|null  $enabled  Kill switch; when it returns
     *                                           false, applyFilters() hands
     *                                           the value back untouched.
     */
    public function __construct(
        private readonly Container $container,
        private readonly ?Closure $enabled = null,
    ) {}

    /**
     * Registers a callback on a filter hook.
     *
     * @param  callable|class-string  $callback
     *
     * @throws InvalidArgumentException When the callback cannot be invoked.
     */
    public function filter(string $hook, callable|string $callback, int $priority = self::DEFAULT_PRIORITY): static
    {
        if (is_string($callback) && ! is_callable($callback)
            && ! (class_exists($callback) && method_exists($callback, '__invoke'))
        ) {
            throw new InvalidArgumentException(
                "Filter callback [{$callback}] for hook [{$hook}] is not callable or an invokable class."
            );
        }

        $this->filters[$hook][$priority][] = $callback;

        ksort($this->filters[$hook]);

        return $this;
    }

    /**
     * Passes $value through every callback registered on $hook.
     *
     * @param  mixed  ...$context  Extra read-only arguments for the callbacks.
     */
    public function applyFilters(string $hook, mixed $value, mixed ...$context): mixed
    {
        if (empty($this->filters[$hook]) || ! $this->isEnabled()) {
            return $value;
        }

        // foreach iterates a copy, so a callback registering or removing
        // filters mid-run does not disturb the current pass.
        foreach ($this->filters[$hook] as $callbacks) {
            foreach ($callbacks as $callback) {
                $value = $this->resolve($callback)($value, ...$context);
            }
        }

        return $value;
    }

    public function hasFilter(string $hook): bool
    {
        return ! empty($this->filters[$hook]);
    }

    /**
     * Removes callbacks from a hook. With no $callback, every callback on
     * the hook is removed (optionally only those at $priority). Returns
     * whether anything was removed.
     *
     * @param  callable|class-string|null  $callback
     */
    public function removeFilter(string $hook, callable|string|null $callback = null, ?int $priority = null): bool
    {
        if (empty($this->filters[$hook])) {
            return false;
        }

        $removed = false;

        foreach ($this->filters[$hook] as $level => $callbacks) {
            if ($priority !== null && $level !== $priority) {
                continue;
            }

            foreach ($callbacks as $index => $registered) {
                if ($callback === null || $registered === $callback) {
                    unset($this->filters[$hook][$level][$index]);
                    $removed = true;
                }
            }

            if (empty($this->filters[$hook][$level])) {
                unset($this->filters[$hook][$level]);
            } else {
                $this->filters[$hook][$level] = array_values($this->filters[$hook][$level]);
            }
        }

        if (empty($this->filters[$hook])) {
            unset($this->filters[$hook]);
        }

        return $removed;
    }

    /**
     * Removes every callback of one hook, or of all hooks when $hook is null.
     */
    public function flush(?string $hook = null): void
    {
        if ($hook === null) {
            $this->filters = [];

            return;
        }

        unset($this->filters[$hook]);
    }

    private function isEnabled(): bool
    {
        return $this->enabled === null || ($this->enabled)();
    }

    /**
     * @param  callable|class-string  $callback
     */
    private function resolve(callable|string $callback): callable
    {
        if (is_string($callback) && ! is_callable($callback)) {
            return $this->container->make($callback);
        }

        return $callback;
    }
}

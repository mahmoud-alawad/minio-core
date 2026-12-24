<?php

namespace Minio\Console;

use Illuminate\Console\Command;
use Minio\Models\Page;

class PublishScheduledPages extends Command
{
    protected $signature = 'minio:publish-scheduled';

    protected $description = 'Announce (PagePublished) the pages whose scheduled publication date has been reached';

    public function handle(): int
    {
        $count = 0;

        Page::query()
            ->published()
            ->whereNull('published_announced_at')
            ->each(function (Page $page) use (&$count) {
                if ($page->announcePublished()) {
                    $count++;
                }
            });

        $this->info("Announced {$count} page(s).");

        return self::SUCCESS;
    }
}

<?php

namespace Minio\Http\Controllers;

use Illuminate\Http\Response;
use Minio\Models\Page;
use Minio\Services\LocalizationManager;

/**
 * /sitemap.xml: every published page in each locale it has a slug for, with
 * hreflang alternates. Pages marked "noindex" are left out.
 */
class SitemapController extends Controller
{
    public function __invoke(LocalizationManager $localization): Response
    {
        $pages = Page::published()->get()->reject(fn (Page $page) => str_contains((string) $page->robots, 'noindex'));

        $locales = $localization->getSupportedLocales();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

        foreach ($pages as $page) {
            $paths = $page->publicPaths();

            foreach ($paths as $locale => $path) {
                $xml .= "  <url>\n    <loc>".e(url($path))."</loc>\n";

                if ($page->updated_at) {
                    $xml .= '    <lastmod>'.$page->updated_at->toAtomString()."</lastmod>\n";
                }

                if (count($paths) > 1) {
                    foreach ($locales as $alternate) {
                        if (isset($paths[$alternate])) {
                            $xml .= '    <xhtml:link rel="alternate" hreflang="'.e($alternate).'" href="'.e(url($paths[$alternate]))."\"/>\n";
                        }
                    }
                }

                $xml .= "  </url>\n";
            }
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}

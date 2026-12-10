<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Client;
use App\Models\Content;
use App\Models\Faq;
use App\Models\Service;
use App\Models\Team;
use App\Support\ContentSlug;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use XMLWriter;

class SitemapGenerator
{
    /**
     * @return array<string, array{path: string, changefreq: string, priority: string, category?: bool}>
     */
    private function sources(): array
    {
        return [
            // Dynamic: active categories use /category/{type}/{slug}.
            Category::class => ['path' => '/category', 'changefreq' => 'monthly', 'priority' => '0.5', 'category' => true],
            // Dynamic: published, active, public blog content uses /blogs/{slug}.
            Content::class => ['path' => '/blogs', 'changefreq' => 'weekly', 'priority' => '0.7'],
            // Dynamic: published, active services use /service/{slug}.
            Service::class => ['path' => '/service', 'changefreq' => 'monthly', 'priority' => '0.7'],
            // Dynamic: published, active clients use /client/{slug}.
            Client::class => ['path' => '/client', 'changefreq' => 'yearly', 'priority' => '0.4'],
            // Dynamic: published, active team members use /team/{slug}.
            Team::class => ['path' => '/team', 'changefreq' => 'yearly', 'priority' => '0.4'],
            Faq::class => ['path' => '/faq', 'changefreq' => 'monthly', 'priority' => '0.5'],
        ];
    }

    /**
     * @return list<array{path: string, changefreq: string, priority: string}>
     */
    private function staticPages(): array
    {
        return [
            // Static public landing page.
            ['path' => '/', 'changefreq' => 'daily', 'priority' => '1.0'],
            // Static institutional information page.
            ['path' => '/about', 'changefreq' => 'monthly', 'priority' => '0.7'],
            // Static academic programs page.
            ['path' => '/academics', 'changefreq' => 'monthly', 'priority' => '0.6'],
            // Static admissions information page.
            ['path' => '/admissions', 'changefreq' => 'monthly', 'priority' => '0.6'],
            // Static campus information page.
            ['path' => '/campus-life', 'changefreq' => 'monthly', 'priority' => '0.5'],
            // Static news listing page; individual articles are dynamic records.
            ['path' => '/news', 'changefreq' => 'weekly', 'priority' => '0.7'],
            // Static contact page.
            ['path' => '/contact', 'changefreq' => 'monthly', 'priority' => '0.5'],
            // Static privacy policy page.
            ['path' => '/privacy-policy', 'changefreq' => 'yearly', 'priority' => '0.2'],
            // Static terms and conditions page.
            ['path' => '/terms-and-conditions', 'changefreq' => 'yearly', 'priority' => '0.2'],
            // Static accessibility information page.
            ['path' => '/accessibility', 'changefreq' => 'yearly', 'priority' => '0.2'],
        ];
    }

    public function generate(): string
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach ($this->staticPages() as $page) {
            $this->writeUrl($xml, $baseUrl.$page['path'], null, $page['changefreq'], $page['priority']);
        }

        foreach ($this->sources() as $model => $source) {
            $query = $model::query()
                ->whereNotNull('slug')
                ->where('slug', '<>', '');

            if ($source['category'] ?? false) {
                $query->where('status_checking', 'active')
                    ->whereNotNull('type')
                    ->where('type', '<>', '');
            } else {
                $this->onlyPublished($query);
                if ($model === Content::class) {
                    $this->onlyPublicContent($query);
                }
            }

            $columns = isset($source['category'])
                ? ['id', 'slug', 'type', 'updated_at']
                : ($model === Content::class
                    ? ['id', 'slug', 'title', 'updated_at']
                    : ['id', 'slug', 'updated_at']);

            $query->select($columns)
                ->orderBy('id')
                ->chunkById(500, function ($records) use ($xml, $baseUrl, $source) {
                    foreach ($records as $record) {
                        $slug = $record instanceof Content
                            ? ContentSlug::normalizeLegacyTitleSlug($record->title, $record->slug)
                            : $record->slug;
                        if (blank($slug)) {
                            continue;
                        }

                        $path = $source['path'];
                        if ($source['category'] ?? false) {
                            $path .= '/'.rawurlencode($record->type);
                        }

                        $path .= '/'.rawurlencode($slug);
                        $this->writeUrl(
                            $xml,
                            $baseUrl.$path,
                            $record->updated_at,
                            $source['changefreq'],
                            $source['priority'],
                        );
                    }
                });
        }

        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private function onlyPublished(Builder $query): void
    {
        $query->where('status', 'published')
            ->where('status_checking', 'active')
            ->where(function (Builder $query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    private function onlyPublicContent(Builder $query): void
    {
        $query->where(function (Builder $query) {
            $query->whereNull('extra->access_type')
                ->orWhereIn('extra->access_type', ['public', 'open']);
        });
    }

    private function writeUrl(
        XMLWriter $xml,
        string $location,
        ?CarbonInterface $lastModified,
        string $changeFrequency,
        string $priority,
    ): void {
        $xml->startElement('url');
        $xml->writeElement('loc', $location);

        if ($lastModified) {
            $xml->writeElement('lastmod', $lastModified->toAtomString());
        }

        $xml->writeElement('changefreq', $changeFrequency);
        $xml->writeElement('priority', $priority);
        $xml->endElement();
    }
}

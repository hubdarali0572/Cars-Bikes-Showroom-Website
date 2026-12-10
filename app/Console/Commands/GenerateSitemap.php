<?php

namespace App\Console\Commands;

use App\Support\SitemapGenerator;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Write the current dynamic sitemap to public/sitemap.xml';

    public function handle(): int
    {
        $xml = app(SitemapGenerator::class)->generate();
        $path = public_path('sitemap.xml');

        if (file_put_contents($path, $xml) === false) {
            $this->error("Unable to write sitemap to {$path}.");

            return self::FAILURE;
        }

        $this->info('Sitemap snapshot generated with '.substr_count($xml, '<url>').' URLs at '.$path.'.');

        return self::SUCCESS;
    }
}
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class FetchSeedImages extends Command
{
    protected $signature = 'shop:fetch-images {--no-seed : Only download, do not re-run the seeder}';

    protected $description = 'Download real photos for the demo products, categories and the home page hero, then re-seed.';

    private array $images = [

        'earbuds' => 'earbuds,headphones',
        'smartwatch' => 'smartwatch',
        'speaker' => 'bluetooth,speaker',
        'tshirt' => 'tshirt',
        'sneakers' => 'sneakers',
        'sunglasses' => 'sunglasses',
        'mugs' => 'coffee,mug',
        'pan' => 'frying,pan',
        'lamp' => 'desk,lamp',
        'lipstick' => 'lipstick',
        'serum' => 'skincare,serum',
        'perfume' => 'perfume,bottle',
        'yogamat' => 'yoga,mat',
        'dumbbells' => 'dumbbells',
        'football' => 'football,ball',
        'mouse' => 'computer,mouse',
        'powerbank' => 'power,bank',
        'wallet' => 'leather,wallet',
        'backpack' => 'backpack',
        'kettle' => 'electric,kettle',
        'bedsheet' => 'bed,sheets',
        'facecream' => 'face,cream',
        'nailpolish' => 'nail,polish',
        'racket' => 'badminton,racket',
        'bottle' => 'water,bottle',

        'category-electronics' => 'electronics,gadget',
        'category-fashion' => 'fashion,clothes',
        'category-home' => 'kitchen,home',
        'category-beauty' => 'cosmetics,makeup',
        'category-sports' => 'fitness,gym',
    ];

    public function handle(): int
    {
        File::ensureDirectoryExists(public_path('images/seed'));

        $downloaded = 0;
        $n = 0;

        foreach ($this->images as $name => $keywords) {
            $n++;
            $this->line("Downloading {$name} ...");
            if ($this->download("https://loremflickr.com/700/700/{$keywords}?lock={$n}", public_path("images/seed/{$name}.jpg"))) {
                $downloaded++;
            }
        }

        $this->line('Downloading hero image ...');
        if ($this->download('https://loremflickr.com/900/900/shopping,store?lock=99', public_path('images/hero.jpg'))) {
            $downloaded++;
        }

        $this->info("Downloaded {$downloaded} of " . (count($this->images) + 1) . ' images.');

        if ($downloaded === 0) {
            $this->error('No image could be downloaded. Check your internet connection and try again.');
            return self::FAILURE;
        }

        if (!$this->option('no-seed')) {
            $this->call('db:seed');
        }

        return self::SUCCESS;
    }

    private function download(string $url, string $path): bool
    {
        try {
            $response = Http::timeout(40)->withOptions(['allow_redirects' => true])->get($url);

            $type = (string) $response->header('Content-Type');
            if (!$response->successful() || !str_starts_with($type, 'image/') || strlen($response->body()) < 5000) {
                $this->warn('  skipped (not a valid image response)');
                return false;
            }

            File::put($path, $response->body());
            return true;
        } catch (\Throwable $e) {
            $this->warn('  failed: ' . $e->getMessage());
            return false;
        }
    }
}

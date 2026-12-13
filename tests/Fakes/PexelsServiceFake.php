<?php

namespace Tests\Fakes;

use Bugo\PexelsLaravel\Services\PexelsService;

/**
 * Replaces the Pexels API client, so that tests never send real requests.
 */
class PexelsServiceFake extends PexelsService
{
    /** Queries passed to getRandomImage(). */
    public array $requestedQueries = [];

    /** Queries passed to getFallbackImageData(). */
    public array $fallbackQueries = [];

    public array $usageStats = [
        'hourly' => 0,
        'hourly_limit' => 200,
        'monthly' => 0,
        'monthly_limit' => 20000,
        'remaining_hourly' => 200,
        'remaining_monthly' => 20000,
    ];

    public function __construct()
    {
        // The real service creates an API client here; the fake never talks to the API.
    }

    public function getRandomImage(string $query = 'nature'): array
    {
        $this->requestedQueries[] = $query;

        return [
            'url' => "https://images.pexels.test/{$query}/original.jpg",
            'photographer' => "Photographer of {$query}",
            'photographer_url' => "https://www.pexels.test/@{$query}",
            'pexels_url' => "https://www.pexels.test/photo/{$query}/",
            'alt' => "{$query} image",
        ];
    }

    public function getFallbackImageData(string $query = 'nature'): array
    {
        $this->fallbackQueries[] = $query;

        return [
            'url' => "https://images.pexels.test/fallback/{$query}.jpg",
            'photographer' => 'Pexels',
            'photographer_url' => 'https://www.pexels.test/@pexels',
            'pexels_url' => "https://www.pexels.test/fallback/{$query}/",
            'alt' => "Fallback {$query} image",
        ];
    }

    public function getUsageStats(): array
    {
        return $this->usageStats;
    }

    public function exhaustQuota(): self
    {
        $this->usageStats['remaining_hourly'] = 9;
        $this->usageStats['remaining_monthly'] = 99;

        return $this;
    }
}

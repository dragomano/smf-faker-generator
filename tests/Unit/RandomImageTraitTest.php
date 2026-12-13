<?php

namespace Tests\Unit;

use Database\Factories\RandomImageTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RandomImageTraitTest extends TestCase
{
    private const CATEGORIES = ['nature', 'technology', 'business', 'people', 'travel', 'food', 'animals'];

    private const IMAGE = [
        'url' => 'https://images.example.test/photo.jpg',
        'alt' => 'A photo',
        'photographer' => 'Jane Doe',
        'photographer_url' => 'https://www.example.test/@jane',
        'pexels_url' => 'https://www.example.test/photo/',
    ];

    public function test_uses_a_random_placeholder_when_pexels_is_not_used(): void
    {
        $image = $this->images()->imageData(usePexels: false);

        $this->assertStringStartsWith('https://picsum.photos/600/300?random=', $image['url']);
        $this->assertSame('Random image', $image['alt']);
        $this->assertSame('', $image['photographer']);
        $this->assertSame([], $this->pexels->requestedQueries);
        $this->assertSame([], $this->pexels->fallbackQueries);
    }

    public function test_fetches_a_random_image_from_pexels_while_the_quota_is_enough(): void
    {
        $content = $this->images()->content('bbc');

        $this->assertCount(1, $this->pexels->requestedQueries);
        $this->assertContains($this->pexels->requestedQueries[0], self::CATEGORIES);
        $this->assertStringContainsString('/' . $this->pexels->requestedQueries[0] . '/original.jpg', $content);
        $this->assertSame([], $this->pexels->fallbackQueries);
    }

    public function test_the_quota_is_enough_right_at_the_thresholds(): void
    {
        $this->pexels->usageStats = array_merge($this->pexels->usageStats, ['remaining_hourly' => 10, 'remaining_monthly' => 100]);

        $this->images()->content('bbc');

        $this->assertCount(1, $this->pexels->requestedQueries);
    }

    #[DataProvider('exhaustedQuotas')]
    public function test_falls_back_to_a_static_image_when_the_quota_is_almost_exhausted(array $remaining): void
    {
        $this->pexels->usageStats = array_merge($this->pexels->usageStats, $remaining);

        $content = $this->images()->content('html');

        $this->assertSame([], $this->pexels->requestedQueries);
        $this->assertCount(1, $this->pexels->fallbackQueries);
        $this->assertContains($this->pexels->fallbackQueries[0], self::CATEGORIES);
        $this->assertStringContainsString('/fallback/', $content);
    }

    public static function exhaustedQuotas(): array
    {
        return [
            'hourly requests' => [['remaining_hourly' => 9]],
            'monthly requests' => [['remaining_monthly' => 99]],
        ];
    }

    #[DataProvider('attributedFormats')]
    public function test_renders_the_image_with_attribution(string $format, string $expected): void
    {
        $this->assertSame($expected, $this->images()->render(self::IMAGE, $format));
    }

    public static function attributedFormats(): array
    {
        return [
            'bbc' => ['bbc', '[img alt=A photo]https://images.example.test/photo.jpg[/img][br][size=3]Photo by [url=https://www.example.test/@jane]Jane Doe[/url] on [url=https://www.example.test/photo/]Pexels[/url][/size][br]'],
            'markdown' => ['markdown', "![A photo](https://images.example.test/photo.jpg)\n*Photo by [Jane Doe](https://www.example.test/@jane) on [Pexels](https://www.example.test/photo/)*\n"],
            'html' => ['html', '<img src="https://images.example.test/photo.jpg" alt="A photo" style="max-width: 100%; height: auto;"><br><div style="font-size: 12px; color: #666; margin-top: 5px;">Photo by <a href="https://www.example.test/@jane" target="_blank">Jane Doe</a> on <a href="https://www.example.test/photo/" target="_blank">Pexels</a></div>'],
        ];
    }

    #[DataProvider('plainFormats')]
    public function test_renders_the_image_without_attribution(string $format, string $expected): void
    {
        $this->assertSame($expected, $this->images()->render(self::IMAGE, $format, withAttribution: false));
        $this->assertSame($expected, $this->images()->render(array_merge(self::IMAGE, ['photographer' => '']), $format));
    }

    public static function plainFormats(): array
    {
        return [
            'bbc' => ['bbc', '[img alt=A photo]https://images.example.test/photo.jpg[/img][br]'],
            'markdown' => ['markdown', "![A photo](https://images.example.test/photo.jpg)\n"],
            'html' => ['html', '<img src="https://images.example.test/photo.jpg" alt="A photo" style="max-width: 100%; height: auto;"><br>'],
        ];
    }

    public function test_unknown_formats_are_rendered_as_html(): void
    {
        $this->assertStringStartsWith('<img src="', $this->images()->render(self::IMAGE, 'php'));
    }

    public function test_placeholder_images_are_distinct(): void
    {
        $urls = array_map(fn () => $this->images()->imageData(usePexels: false)['url'], range(1, 3));

        $this->assertCount(3, array_unique($urls));
        $this->assertMatchesRegularExpression('/^https:\/\/picsum\.photos\/600\/300\?random=[0-9a-f]{32}$/', $urls[0]);
    }

    /** The trait's protected methods, exposed for the test. */
    private function images(): object
    {
        return new class {
            use RandomImageTrait;

            public function content(string $format, bool $usePexels = true, bool $withAttribution = true): string
            {
                return $this->generateImageContent($format, $usePexels, $withAttribution);
            }

            public function imageData(bool $usePexels = true): array
            {
                return $this->getRandomImageData($usePexels);
            }

            public function render(array $imageData, string $format, bool $withAttribution = true): string
            {
                return $this->formatImageWithAttribution($imageData, $format, $withAttribution);
            }
        };
    }
}

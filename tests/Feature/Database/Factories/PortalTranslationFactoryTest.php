<?php

namespace Tests\Feature\Database\Factories;

use App\Models\PortalTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalTranslationFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_makes_an_english_translation(): void
    {
        $translation = PortalTranslation::factory()->make();

        $this->assertSame('english', $translation->lang);
        $this->assertNotSame('', $translation->title);
        $this->assertDoesNotMatchRegularExpression('/[.]$/', $translation->title);
        $this->assertLessThanOrEqual(255, mb_strlen($translation->title));
        $this->assertNotSame('', $translation->content);
        $this->assertNotSame('', $translation->description);
        $this->assertLessThanOrEqual(500, mb_strlen($translation->description), 'Must fit into the 510 character column');
    }

    public function test_persists_a_translation_of_an_item(): void
    {
        $translation = PortalTranslation::factory()->create(['item_id' => 1, 'type' => 'page'])->fresh();

        $this->assertSame(1, $translation->item_id);
        $this->assertSame('page', $translation->type);
        $this->assertSame('english', $translation->lang);
    }

    #[DataProvider('imageFormats')]
    public function test_with_random_image_starts_the_content_with_an_image_of_the_given_format(string $format, string $prefix): void
    {
        $translation = PortalTranslation::factory()->withRandomImage($format)->make();

        $this->assertStringStartsWith($prefix, $translation->content);
        $this->assertCount(1, $this->pexels->requestedQueries);
    }

    public static function imageFormats(): array
    {
        return [
            'bbc' => ['bbc', '[img alt='],
            'html' => ['html', '<img src="'],
            'markdown' => ['markdown', '!['],
        ];
    }
}

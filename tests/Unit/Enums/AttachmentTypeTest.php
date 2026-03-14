<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\AttachmentType;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Tests\DataProviders\AttachmentTypeDataProvider;

class AttachmentTypeTest extends TestCase
{
    #[DataProviderExternal(AttachmentTypeDataProvider::class, 'fromMimeProvider')]
    public function test_from_mime_returns_expected_type(string $mime, AttachmentType $expected): void
    {
        $this->assertSame($expected, AttachmentType::fromMime($mime));
    }

    #[DataProviderExternal(AttachmentTypeDataProvider::class, 'typesWithAllowedMimesProvider')]
    public function test_allowed_mimes_returns_non_empty_array(AttachmentType $type): void
    {
        $this->assertNotEmpty($type->allowedMimes());
    }

    public function test_image_allowed_mimes_contains_png(): void
    {
        $this->assertContains('image/png', AttachmentType::Image->allowedMimes());
    }

    public function test_max_size_kb_returns_positive_integer(): void
    {
        $this->assertGreaterThan(0, AttachmentType::Image->maxSizeKb());
        $this->assertGreaterThan(0, AttachmentType::Video->maxSizeKb());
    }

    public function test_all_mimes_returns_unique_flat_list(): void
    {
        $mimes = AttachmentType::allMimes();
        $this->assertIsArray($mimes);
        $this->assertNotEmpty($mimes);
        $this->assertSame($mimes, array_values(array_unique($mimes)));
    }

    public function test_max_file_size_kb_returns_max_of_all_types(): void
    {
        $max = AttachmentType::maxFileSizeKb();
        $this->assertGreaterThanOrEqual(AttachmentType::Image->maxSizeKb(), $max);
        $this->assertGreaterThanOrEqual(AttachmentType::Video->maxSizeKb(), $max);
    }
}

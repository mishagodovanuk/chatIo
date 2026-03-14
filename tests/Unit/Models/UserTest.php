<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_avatar_url_returns_storage_url_when_avatar_path_set(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['avatar_path' => 'avatars/abc.jpg']);

        $this->assertStringContainsString('avatars/abc.jpg', $user->avatar_url);
    }

    public function test_avatar_url_returns_default_when_avatar_path_null(): void
    {
        $user = User::factory()->create(['avatar_path' => null]);

        $this->assertStringContainsString('default-avatar', $user->avatar_url);
    }
}

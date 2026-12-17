<?php

declare(strict_types=1);

namespace Cosmos\Media\Tests;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Media\Application\Service\UploadMedia;
use Cosmos\Media\Domain\Exception\InvalidMedia;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_upload_resize_describe_and_delete_in_admin(): void
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');

        $this->post('/admin/media', ['files' => [UploadedFile::fake()->image('cat.jpg', 800, 600)]])->assertRedirect('/admin/media');
        $this->assertDatabaseHas('media', ['name' => 'cat.jpg', 'width' => 800]);
        $this->get('/admin/media')->assertOk()->assertSee('cat.jpg');
        $this->assertCount(1, Storage::disk('public')->allFiles('media/resized/320'));
        $this->get('/admin/media/1/edit')->assertOk()->assertSee('Alternative text');

        $version = $this->app->make(CacheManager::class)->tagVersion('media:1');
        $this->put('/admin/media/1', ['name' => 'cat.jpg', 'alt' => 'A cat'])->assertRedirect();
        $this->assertDatabaseHas('media', ['alt' => 'A cat']);
        $this->assertNotSame($version, $this->app->make(CacheManager::class)->tagVersion('media:1'));

        $this->delete('/admin/media/1')->assertRedirect();
        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_type_comes_from_the_content_and_svg_is_refused(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'm');
        file_put_contents($file, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->expectException(InvalidMedia::class);
        $this->app->make(UploadMedia::class)->handle($file, 'innocent.png');
    }

    public function test_only_listed_widths_are_generated(): void
    {
        $upload = UploadedFile::fake()->image('wide.png', 2000, 100);
        $media = $this->app->make(UploadMedia::class)->handle($upload->getRealPath(), 'wide.png');
        $storage = $this->app->make(MediaStorage::class);

        $this->assertSame($storage->url($media), $storage->url($media, 777));
        $this->assertStringContainsString('/resized/640/', $storage->url($media, 640));
    }
}

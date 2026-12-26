<?php

declare(strict_types=1);

namespace Cosmos\Media\Tests;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Media\Application\Service\UploadMedia;
use Cosmos\Media\Domain\Exception\InvalidMedia;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
        $this->signInAdmin();

        $this->post('/admin/media', ['files' => [UploadedFile::fake()->image('cat.jpg', 800, 600)]])->assertRedirect('/admin/media');
        $this->assertDatabaseHas('media', ['name' => 'cat.jpg', 'width' => 800]);
        $this->get('/admin/media')->assertOk()->assertSee('cat.jpg');
        $this->assertCount(1, Storage::disk('public')->allFiles('media/resized/320'));
        $id = DB::table('media')->value('id');
        $this->get("/admin/media/{$id}/edit")->assertOk()->assertSee('Alternative text');

        $version = $this->app->make(CacheManager::class)->tagVersion("media:{$id}");
        $this->put("/admin/media/{$id}", ['name' => 'cat.jpg', 'alt' => 'A cat'])->assertRedirect();
        $this->assertDatabaseHas('media', ['alt' => 'A cat']);
        $this->assertNotSame($version, $this->app->make(CacheManager::class)->tagVersion("media:{$id}"));

        $this->delete("/admin/media/{$id}")->assertRedirect();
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

<?php

namespace MrCatz\DataTable\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use MrCatz\DataTable\Tests\TestCase;

class EditorImageUploadTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('mrcatz.editor_image', [
            'mode' => 'upload', 'disk' => 'public', 'path' => 'editor-images', 'max_size' => 2048,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(new User());
    }

    private function upload(string $name, string $content, array $extra = [])
    {
        // A real file, not UploadedFile::fake(): the fake guesses its MIME type
        // from the filename, which is exactly what must not be trusted here.
        $tmp = tempnam(sys_get_temp_dir(), 'mrcatz');
        file_put_contents($tmp, $content);

        return $this->post('/mrcatz/editor/upload-image', [
            'image' => new UploadedFile($tmp, $name, null, null, true),
        ] + $extra, ['Accept' => 'application/json']);
    }

    public function test_extension_is_derived_from_content_not_client_name(): void
    {
        $this->upload('evil.html', base64_decode(self::PNG))->assertOk();

        $files = Storage::disk('public')->allFiles();
        $this->assertCount(1, $files);
        $this->assertMatchesRegularExpression('#^editor-images/tmp/\w+\.png$#', $files[0]);
    }

    public function test_non_image_is_rejected(): void
    {
        $this->upload('evil.png', '<script>alert(1)</script>')->assertStatus(422);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_path_traversal_is_rejected_and_custom_path_works(): void
    {
        $png = base64_decode(self::PNG);

        $this->upload('a.png', $png, ['path' => '../secret'])->assertStatus(422);
        $this->upload('a.png', $png, ['path' => 'posts/images'])->assertOk();

        $this->assertStringStartsWith('posts/images/tmp/', Storage::disk('public')->allFiles()[0]);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\Middleware as ControllerMiddleware;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\FileUploadController;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Tests\TestCase;

class LivewireFileUploadConfigTest extends TestCase
{
    public function test_livewire_temporary_upload_configuration_uses_private_disk_safe_rules_and_throttle_middleware(): void
    {
        $this->assertSame('private', config('livewire.temporary_file_upload.disk'));
        $this->assertSame('livewire-tmp', FileUploadConfiguration::directory());
        $this->assertSame(
            ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            FileUploadConfiguration::rules(),
        );
        $this->assertSame(['throttle:60,1'], FileUploadConfiguration::middleware());

        $previewMimes = config('livewire.temporary_file_upload.preview_mimes');
        $this->assertSame(['png', 'jpg', 'jpeg', 'webp'], $previewMimes);
        $this->assertNotContains('svg', $previewMimes);

        $controllerMiddleware = collect(FileUploadController::middleware())
            ->map(static fn (ControllerMiddleware $item): string => (string) $item->middleware)
            ->all();

        $this->assertSame(['web', 'throttle:60,1'], $controllerMiddleware);
    }

    public function test_livewire_upload_endpoint_requires_valid_signature_and_blocks_disallowed_file_types(): void
    {
        FileUploadConfiguration::storage();

        // Unsigned POST requests must fail closed with 401.
        $this->postJson(route('livewire.upload-file'), [
            'files' => [UploadedFile::fake()->image('unsigned.png')],
        ])->assertUnauthorized();

        $signedUploadUrl = (new GenerateSignedUploadUrl)->forLocal();

        // Valid raster image via relative signed URL succeeds.
        $this->postJson($signedUploadUrl, [
            'files' => [UploadedFile::fake()->image('asset-photo.png', 200, 200)],
        ])
            ->assertOk()
            ->assertJsonStructure(['paths' => [0]]);

        // Valid relative signature uploading disallowed script or SVG files is rejected cleanly (422).
        $this->postJson($signedUploadUrl, [
            'files' => [UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php')],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['files.0']);

        $this->postJson(URL::temporarySignedRoute('livewire.upload-file', now()->addMinutes(5), absolute: false), [
            'files' => [UploadedFile::fake()->createWithContent('xss.svg', '<svg><script>alert(1)</script></svg>')],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['files.0']);
    }
}

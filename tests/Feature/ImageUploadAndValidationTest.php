<?php

namespace Tests\Feature;

use App\Concerns\ValidatesTenantForms;
use App\Services\TenantStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithFileUploads;
use Tests\TestCase;

class ImageUploadAndValidationTest extends TestCase
{
    public function test_tenant_storage_service_validates_and_stores_images_with_hashed_filenames(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $storageService = app(TenantStorageService::class);

        $logo = UploadedFile::fake()->image('../malicious-original-name.png', 400, 400)->size(150);
        $publicPath = $storageService->storeImage(
            file: $logo,
            directory: '/logos/acme/',
            isPublic: true,
            maxKilobytes: 512,
            dimensions: Rule::dimensions()->maxWidth(800)->maxHeight(800),
        );

        $this->assertStringStartsWith('logos/acme/', $publicPath);
        $this->assertStringNotContainsString('malicious-original-name', $publicPath);
        $storageService->publicDisk()->assertExists($publicPath);
        $storageService->privateDisk()->assertMissing($publicPath);

        // Private default when $isPublic is omitted (e.g., asset/service-report photos).
        $photo = UploadedFile::fake()->image('compressor.webp', 600, 600)->size(200);
        $privatePath = $storageService->storeImage($photo, 'work-orders/photos');

        $this->assertStringStartsWith('work-orders/photos/', $privatePath);
        $storageService->privateDisk()->assertExists($privatePath);
        $storageService->publicDisk()->assertMissing($privatePath);
    }

    public function test_tenant_storage_service_rejects_svg_non_images_oversized_images_and_unsafe_paths(): void
    {
        Storage::fake('private');

        $storageService = app(TenantStorageService::class);

        try {
            $storageService->storeImage(
                UploadedFile::fake()->createWithContent('icon.svg', '<svg><script>alert(1)</script></svg>'),
                'uploads',
            );
            $this->fail('Expected SVG image upload to throw ValidationException.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('image', $exception->errors());
        }

        try {
            $storageService->storeImage(
                UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
                'uploads',
            );
            $this->fail('Expected non-image PDF upload to throw ValidationException.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('image', $exception->errors());
        }

        try {
            $storageService->storeImage(
                UploadedFile::fake()->image('too-wide.jpg', 1200, 1200),
                'uploads',
                dimensions: Rule::dimensions()->maxWidth(800),
            );
            $this->fail('Expected oversized image dimensions to throw ValidationException.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('image', $exception->errors());
        }

        $this->expectException(InvalidArgumentException::class);
        $storageService->storeImage(UploadedFile::fake()->image('ok.png'), '../outside');
    }

    public function test_store_images_rolls_back_batch_validation_without_orphaning_files_and_integrates_with_livewire(): void
    {
        Storage::fake('private');

        $storageService = app(TenantStorageService::class);

        // If item #2 is invalid, item #1 must NOT be written to disk.
        try {
            $storageService->storeImages(
                [
                    UploadedFile::fake()->image('valid-first.png', 200, 200),
                    UploadedFile::fake()->create('invalid-second.pdf', 100, 'application/pdf'),
                ],
                'service-reports/10/photos',
            );
            $this->fail('Expected storeImages batch validation to fail before persisting.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('images.1', $exception->errors());
            $this->assertSame([], $storageService->privateDisk()->allFiles('service-reports/10/photos'));
        }

        // Livewire component using ValidatesTenantForms + WithFileUploads delegates persistence cleanly to TenantStorageService.
        $component = new class extends Component
        {
            use ValidatesTenantForms;
            use WithFileUploads;

            public mixed $photo = null;

            public string $storedPath = '';

            /**
             * @return array<string, list<mixed>>
             */
            protected function rules(): array
            {
                return [
                    'photo' => $this->imageFileRules(required: true, maxKilobytes: 1024),
                ];
            }

            public function save(TenantStorageService $storage): void
            {
                $this->validate();

                /** @var UploadedFile $uploadedPhoto */
                $uploadedPhoto = $this->photo;
                $this->storedPath = $storage->storeImage($uploadedPhoto, 'assets/photos');
            }

            public function render(): string
            {
                return '<div>probe</div>';
            }
        };

        Livewire::test($component::class)
            ->set('photo', UploadedFile::fake()->image('chiller.jpg', 500, 500)->size(120))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('storedPath', static fn (string $path): bool => str_starts_with($path, 'assets/photos/'));

        $this->assertCount(1, $storageService->privateDisk()->allFiles('assets/photos'));
    }
}

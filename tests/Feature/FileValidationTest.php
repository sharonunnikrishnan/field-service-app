<?php

namespace Tests\Feature;

use App\Concerns\ValidatesTenantForms;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithFileUploads;
use Tests\TestCase;

class FileValidationTest extends TestCase
{
    public function test_image_and_document_file_rules_accept_valid_files_and_reject_unsafe_types_or_oversized_uploads(): void
    {
        $component = new class extends Component
        {
            use ValidatesTenantForms;
            use WithFileUploads;

            public mixed $logo = null;

            public mixed $document = null;

            /**
             * @return array<string, list<mixed>>
             */
            protected function rules(): array
            {
                return [
                    'logo' => $this->imageFileRules(
                        required: false,
                        maxKilobytes: 512,
                        dimensions: Rule::dimensions()->maxWidth(800)->maxHeight(800),
                    ),
                    'document' => $this->documentFileRules(
                        required: true,
                        maxKilobytes: 1024,
                    ),
                ];
            }

            public function submit(): void
            {
                $this->validate();
            }

            public function render(): string
            {
                return '<div>probe</div>';
            }
        };

        $validImage = UploadedFile::fake()->image('company-logo.png', 400, 400)->size(200);
        $validPdf = UploadedFile::fake()->create('vendor-invoice.pdf', 512, 'application/pdf');

        Livewire::test($component::class)
            ->set('logo', $validImage)
            ->set('document', $validPdf)
            ->call('submit')
            ->assertHasNoErrors();

        // Nullable image field allows null when required document is valid.
        Livewire::test($component::class)
            ->set('logo', null)
            ->set('document', UploadedFile::fake()->create('receipt.pdf', 120, 'application/pdf'))
            ->call('submit')
            ->assertHasNoErrors();

        // SVG image and PHP script uploads are blocked immediately at Livewire's temporary upload gate.
        $svgUpload = UploadedFile::fake()->createWithContent(
            'malicious.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        );
        $phpUpload = UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php');

        Livewire::test($component::class)
            ->set('logo', $svgUpload)
            ->assertHasErrors(['logo']);

        Livewire::test($component::class)
            ->set('document', $phpUpload)
            ->assertHasErrors(['document']);

        // PDF is valid at temp upload gate, then rejected cleanly by imageFileRules() on submit.
        $pdfForLogo = UploadedFile::fake()->create('not-an-image.pdf', 120, 'application/pdf');
        $wrongFieldTypeTest = Livewire::test($component::class)
            ->set('logo', $pdfForLogo)
            ->set('document', UploadedFile::fake()->create('valid.pdf', 120, 'application/pdf'))
            ->call('submit')
            ->assertHasErrors(['logo']);

        $this->assertNotEmpty($wrongFieldTypeTest->errors()->first('logo'));

        // Oversized document and oversized image dimensions must fail with friendly messages.
        $tooWideImage = UploadedFile::fake()->image('huge-banner.png', 1600, 1200)->size(200);
        $tooLargePdf = UploadedFile::fake()->create('oversized.pdf', 2048, 'application/pdf');

        $oversizedTest = Livewire::test($component::class)
            ->set('logo', $tooWideImage)
            ->set('document', $tooLargePdf)
            ->call('submit')
            ->assertHasErrors(['logo', 'document']);

        $this->assertSame(
            'The document must not be larger than 1024 kilobytes.',
            $oversizedTest->errors()->first('document'),
        );
    }

    public function test_multiple_files_rules_limit_attachment_count_and_validate_each_item(): void
    {
        $component = new class extends Component
        {
            use ValidatesTenantForms;
            use WithFileUploads;

            /** @var list<mixed> */
            public array $photos = [];

            /**
             * @return array<string, list<mixed>>
             */
            protected function rules(): array
            {
                return [
                    'photos' => $this->multipleFilesRules(required: false, maxFiles: 2),
                    'photos.*' => $this->imageFileRules(required: false, maxKilobytes: 512),
                ];
            }

            public function submit(): void
            {
                $this->validate();
            }

            public function render(): string
            {
                return '<div>probe</div>';
            }
        };

        // Valid 2 photos pass.
        Livewire::test($component::class)
            ->set('photos', [
                UploadedFile::fake()->image('before.jpg', 300, 300)->size(100),
                UploadedFile::fake()->image('after.webp', 300, 300)->size(100),
            ])
            ->call('submit')
            ->assertHasNoErrors();

        // Exceeding max count fails with friendly array message.
        $tooMany = Livewire::test($component::class)
            ->set('photos', [
                UploadedFile::fake()->image('p1.png'),
                UploadedFile::fake()->image('p2.png'),
                UploadedFile::fake()->image('p3.png'),
            ])
            ->call('submit')
            ->assertHasErrors(['photos']);

        $this->assertSame(
            'You may upload at most 2 items for photos.',
            $tooMany->errors()->first('photos'),
        );

        // Plain text file is rejected at upload time, while a PDF uploaded into an image array fails on item index using 'photo' label.
        Livewire::test($component::class)
            ->set('photos', [
                UploadedFile::fake()->image('valid.png'),
                UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
            ])
            ->assertHasErrors(['photos.1']);

        $badItem = Livewire::test($component::class)
            ->set('photos', [
                UploadedFile::fake()->image('valid.png'),
                UploadedFile::fake()->create('document.pdf', 50, 'application/pdf'),
            ])
            ->call('submit')
            ->assertHasErrors(['photos.1']);

        $this->assertStringContainsString('photo', $badItem->errors()->first('photos.1'));
    }
}

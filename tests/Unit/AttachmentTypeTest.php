<?php

namespace Tests\Unit;

use App\Models\Attachment;
use PHPUnit\Framework\TestCase;

class AttachmentTypeTest extends TestCase
{
    public function test_jpeg_is_treated_as_image_even_without_mime(): void
    {
        $attachment = new Attachment([
            'file_path' => 'claims/13/lines/59/scan.jpg',
            'original_name' => 'مرفق رقم 1.jpg',
            'mime_type' => null,
        ]);

        $this->assertTrue($attachment->isImage());
        $this->assertFalse($attachment->isPdf());
    }

    public function test_pdf_invoice_is_detected_from_name(): void
    {
        $attachment = new Attachment([
            'file_path' => 'claims/13/lines/59/file.bin',
            'original_name' => 'فواتير العام الابيض.pdf',
            'mime_type' => 'application/octet-stream',
        ]);

        $this->assertTrue($attachment->isPdf());
        $this->assertFalse($attachment->isImage());
    }

    public function test_image_mime_is_enough_without_extension(): void
    {
        $attachment = new Attachment([
            'file_path' => 'claims/1/uuid',
            'original_name' => 'مرفق رقم 2',
            'mime_type' => 'image/jpeg',
        ]);

        $this->assertTrue($attachment->isImage());
    }
}

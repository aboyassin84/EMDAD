<?php

namespace Tests\Feature;

use App\Models\Attachment;
use Tests\TestCase;

class ProjectReportPhotoPageTest extends TestCase
{
    public function test_photo_page_renders_image_tag_instead_of_placeholder(): void
    {
        $attachment = new Attachment([
            'file_path' => 'claims/1/photo.jpg',
            'original_name' => 'مرفق رقم 1.jpg',
            'mime_type' => 'image/jpeg',
        ]);
        $attachment->id = 11;

        $html = view('reports.partials.photo-page', [
            'title' => 'فاتورة المورد الأصلية',
            'attachment' => $attachment,
        ])->render();

        $this->assertStringContainsString('<img', $html);
        $this->assertStringContainsString(route('attachments.preview', $attachment), $html);
        $this->assertStringNotContainsString('مرفق:', $html);
    }

    public function test_photo_page_renders_pdf_host_for_scanned_invoices(): void
    {
        $attachment = new Attachment([
            'file_path' => 'claims/1/invoice.pdf',
            'original_name' => 'فواتير العام الابيض.pdf',
            'mime_type' => 'application/pdf',
        ]);
        $attachment->id = 12;

        $html = view('reports.partials.photo-page', [
            'title' => 'فاتورة المورد الأصلية',
            'attachment' => $attachment,
        ])->render();

        $this->assertStringContainsString('data-pdf-src', $html);
        $this->assertStringNotContainsString('مرفق:', $html);
    }
}

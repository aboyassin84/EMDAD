<?php

namespace App\Support;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SecureUpload
{
    public const MAX_FILES = 12;

    public const MAX_KILOBYTES = 10240;

    public const ALLOWED_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    public static function rules(int $maxKilobytes = self::MAX_KILOBYTES): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'attachments.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:'.$maxKilobytes],
        ];
    }

    public static function dropEmpty(Request $request): void
    {
        $uploaded = collect($request->file('attachments', []))
            ->filter(fn ($file) => $file instanceof UploadedFile && $file->isValid())
            ->values()
            ->all();

        $request->files->set('attachments', $uploaded);

        if ($uploaded === []) {
            $request->request->remove('attachments');
        }
    }

    public static function storeMany(?array $files, string $directory, Model $owner, array $attributes = []): void
    {
        if (! $files) {
            return;
        }

        $files = array_values(array_filter(
            $files,
            fn ($file) => $file instanceof UploadedFile && $file->isValid()
        ));

        if ($files === []) {
            return;
        }

        if (count($files) > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'attachments' => 'لا يمكن رفع أكثر من '.self::MAX_FILES.' ملفات في المرة الواحدة.',
            ]);
        }

        foreach ($files as $file) {
            $stored = self::storeOne($file, $directory);

            $owner->attachments()->create(array_merge([
                'file_path' => $stored['file_path'],
                'original_name' => $stored['original_name'],
                'mime_type' => $stored['mime_type'],
                'size' => $stored['size'],
                'kind' => 'general',
                'uploaded_by' => Auth::id(),
            ], $attributes));
        }
    }

    public static function storeOne(UploadedFile $file, string $directory): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'attachments' => 'أحد الملفات لم يُرفع بشكل صحيح. حاول مرة أخرى.',
            ]);
        }

        $mime = (string) $file->getMimeType();
        if (! isset(self::ALLOWED_MIMES[$mime])) {
            throw ValidationException::withMessages([
                'attachments' => 'نوع الملف غير مسموح به. يُسمح بالصور وPDF وWord وExcel فقط.',
            ]);
        }

        $original = $file->getClientOriginalName();
        if (preg_match('/\.(php|phtml|phar|js|html|htm|svg|exe|bat|cmd|sh)(\.|$)/i', $original)) {
            throw ValidationException::withMessages([
                'attachments' => 'اسم الملف يحتوي امتداداً غير مسموح به.',
            ]);
        }

        $extension = self::ALLOWED_MIMES[$mime];
        $safeName = Str::of(basename($original))
            ->replaceMatches('/[^\p{L}\p{N}\.\-_\s]/u', '_')
            ->limit(120)
            ->toString();

        $storedName = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs($directory, $storedName, 'public');

        return [
            'file_path' => $path,
            'original_name' => $safeName !== '' ? $safeName : ('file.'.$extension),
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ];
    }
}

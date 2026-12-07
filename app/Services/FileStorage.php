<?php

namespace App\Services;

use DOMDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Storage;

class FileStorage
{
    /** Allowed mime types per kind of upload, so a form field can never accept an arbitrary file. */
    private const RULES = [
        'image' => ['mime_types' => 'jpg,jpeg,png,webp,gif,svg', 'max_kb' => 2048],
        'logo' => ['mime_types' => 'png,svg,webp,jpg', 'max_kb' => 1024],
        'document' => ['mime_types' => 'pdf,doc,docx,xls,xlsx,ppt,pptx', 'max_kb' => 5120],
        'evidence' => ['mime_types' => 'pdf,jpg,jpeg,png', 'max_kb' => 2048],
    ];

    public static function validationRules(string $kind): array
    {
        $rule = self::RULES[$kind] ?? self::RULES['document'];

        return ['file', 'max:' . $rule['max_kb'], 'mimes:' . $rule['mime_types']];
    }

    /**
     * @param  string  $disk  'public' untuk konten website, 'local' untuk berkas internal yang hanya boleh
     *                        dibuka lewat controller berpermission.
     */
    public static function store(UploadedFile $file, string $folder, string $kind = 'document', string $disk = 'public'): string
    {
        $name = Str::random(20) . '.' . strtolower($file->getClientOriginalExtension() ?: 'bin');

        $path = $file->storeAs($folder, $name, $disk) ?: $file->path();

        if (str_ends_with($name, '.svg')) {
            $stored = $folder . '/' . $name;

            if (Storage::disk($disk)->exists($stored)) {
                Storage::disk($disk)->put($stored, static::sanitizeSvg((string) Storage::disk($disk)->get($stored)));
            }
        }

        return $path;
    }

    /**
     * SVG adalah XML yang boleh dieksekusi browser, jadi berkas hasil unggahan pengurus
     * dibersihkan dari skrip, handler inline, dan referensi jaringan sebelum disajikan.
     */
    public static function sanitizeSvg(string $svg): string
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument();

        if (! $document->loadXML($svg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            throw ValidationException::withMessages(['file' => 'Berkas SVG tidak valid dan ditolak.']);
        }

        // Elemen SVG berada dalam namespace, jadi pencariannya lewat localName.
        $dangerousTags = ['script', 'foreignobject', 'iframe', 'embed', 'object', 'animate', 'animatetransform', 'set', 'discard', 'use'];
        $dangerousValue = '/\b(javascript|data)\s*:|expression\s*\(|\burl\s*\(\s*["\']?\s*(https?:)?\/\//i';
        $externalValue = '/^(https?:)?\/\//i';

        foreach (iterator_to_array($document->getElementsByTagName('*')) as $element) {
            if (in_array(strtolower($element->localName), $dangerousTags, true)) {
                $element->parentNode?->removeChild($element);

                continue;
            }

            foreach (iterator_to_array($element->attributes) as $attribute) {
                $name = strtolower($attribute->localName);
                $value = (string) $attribute->nodeValue;

                $isEvent = str_starts_with($name, 'on');
                $isStyle = in_array($name, ['style', 'xlink:href'], true);
                $isReference = in_array($name, ['href', 'src'], true);

                if ($isEvent
                    || ($isStyle && preg_match($dangerousValue, $value))
                    || ($isReference && (preg_match($dangerousValue, $value) || preg_match($externalValue, $value)))) {
                    $element->removeAttribute($attribute->nodeName);
                }
            }
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return (string) $document->saveXML();
    }

    public static function delete(?string $path, string $disk = 'public'): void
    {
        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    public static function url(?string $path): string
    {
        return $path ? Storage::disk('public')->url($path) : '';
    }
}

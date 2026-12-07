<?php

namespace Tests\Unit;

use App\Services\FileStorage;
use PHPUnit\Framework\TestCase;

class FileStorageRulesTest extends TestCase
{
    public static function test_each_upload_kind_has_a_mime_whitelist_and_a_size_ceiling(): void
    {
        foreach (['image', 'logo', 'document', 'evidence'] as $kind) {
            $rules = FileStorage::validationRules($kind);

            self::assertContains('file', $rules);
            self::assertMatchesRegularExpression('/^max:\d+$/', $rules[1], "Kind '{$kind}' tidak punya batas ukuran.");
            self::assertMatchesRegularExpression('/^mimes:[a-z,]+$/', $rules[2], "Kind '{$kind}' tidak punya daftar mime.");

            self::assertLessThanOrEqual(5120, (int) substr($rules[1], 4), "Batas upload '{$kind}' melebihi 5 MB.");
        }
    }

    public static function test_executable_and_archive_types_are_never_accepted(): void
    {
        $forbidden = ['php', 'phtml', 'phar', 'sh', 'bat', 'exe', 'js', 'html', 'htm', 'zip', 'rar', 'sql'];

        foreach (['image', 'logo', 'document', 'evidence'] as $kind) {
            $allowed = explode(',', substr(FileStorage::validationRules($kind)[2], 6));

            self::assertNotEmpty($allowed);

            foreach ($forbidden as $extension) {
                self::assertNotContains($extension, $allowed, "Kind '{$kind}' menerima berkas {$extension}.");
            }
        }
    }

    public static function test_documents_may_be_pdf_or_office_but_not_images(): void
    {
        self::assertSame(
            ['file', 'max:5120', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx'],
            FileStorage::validationRules('document')
        );
    }

    public static function test_finance_evidence_only_accepts_pdf_and_flat_images(): void
    {
        $allowed = explode(',', substr(FileStorage::validationRules('evidence')[2], 6));

        self::assertSame(['pdf', 'jpg', 'jpeg', 'png'], $allowed);
    }

    public static function test_an_unknown_kind_falls_back_to_the_strictest_document_rules(): void
    {
        self::assertSame(FileStorage::validationRules('document'), FileStorage::validationRules('avatar'));
    }
}

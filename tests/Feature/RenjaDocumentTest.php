<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\RenjaDocument;
use App\Models\User;
use App\Services\RenjaDraftService;
use App\Services\RenjaWordExporter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use ZipArchive;

class RenjaDocumentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_opd_options_group_aliases_and_preserve_historical_ids(): void
    {
        $directory = app(\App\Services\OpdDirectory::class);
        $options = $directory->options();
        $keys = $options->map(fn ($opd) => \App\Services\IndicatorOpdMapping::nameKey($opd->nama));
        $this->assertCount($keys->count(), $keys->unique());
        $bappeda = $options->first(fn ($opd) => str_contains($opd->nama, 'Perencanaan Pembangunan'));
        $this->assertNotNull($bappeda);
        $ids = $directory->idsFor($bappeda);
        $this->assertContains(4, $ids);
        $this->assertContains(26, $ids);
        $this->assertGreaterThan(0, $bappeda->programs_count);
    }

    private function document(): RenjaDocument
    {
        $opd = Opd::firstOrFail();
        return RenjaDocument::create(app(RenjaDraftService::class)->build($opd, 2027, true) + ['opd_id' => $opd->id, 'year' => 2027, 'title' => 'Renja Pengujian']);
    }

    public function test_operator_cannot_read_or_change_another_opds_document(): void
    {
        $document = $this->document();
        $other = Opd::where('id', '!=', $document->opd_id)->firstOrFail();
        $user = User::factory()->create(['role' => 'operator_opd', 'opd_id' => $other->id]);
        $this->actingAs($user)->get(route('cms.renja.edit', $document))->assertForbidden();
        $this->get(route('cms.renja.preview', $document))->assertForbidden();
        $this->get(route('cms.renja.export', [$document, 'docx']))->assertForbidden();
        $this->put(route('cms.renja.update', $document))->assertForbidden();
        $this->post(route('cms.renja.store'), ['opd_id' => $document->opd_id, 'year' => 2027])->assertForbidden();
    }

    public function test_document_saves_tables_and_rejects_stale_revision(): void
    {
        $document = $this->document();
        $user = User::factory()->create(['role' => 'operator_opd', 'opd_id' => $document->opd_id]);
        $this->actingAs($user)->get(route('cms.renja.edit', $document))->assertOk()->assertSee('Editor Renja');
        $content = $document->content;
        $content['sections']['2.1']['text'] = 'Analisis berdasarkan hasil verifikasi OPD.';
        $payload = ['title' => $document->title, 'revision' => 1, 'status' => 'draft', 'content_json' => json_encode($content)];
        $this->put(route('cms.renja.update', $document), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, $document->fresh()->revision);
        $this->assertSame($content['sections']['2.1']['text'], $document->fresh()->content['sections']['2.1']['text']);
        $this->put(route('cms.renja.update', $document), $payload)->assertStatus(409);
    }

    public function test_word_is_native_ooxml_and_print_escapes_user_content(): void
    {
        $document = $this->document();
        $content = $document->content;
        $content['sections']['1.1']['text'] = '<script>alert(1)</script>';
        $document->update(['content' => $content]);
        $path = app(RenjaWordExporter::class)->export($document);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $xml = $zip->getFromName('word/document.xml');
        $this->assertStringContainsString('<w:tbl>', $xml);
        $this->assertStringContainsString('w:orient="landscape"', $xml);
        $this->assertStringContainsString('Bookman Old Style', $zip->getFromName('word/styles.xml'));
        $this->assertStringContainsString('&lt;script&gt;', $xml);
        $zip->close(); unlink($path);
        $user = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($user)->get(route('cms.renja.preview', $document))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_pdf_contains_portrait_and_landscape_pages(): void
    {
        $bytes = app(\App\Services\RenjaPdfExporter::class)->export($this->document());
        $this->assertStringStartsWith('%PDF-', $bytes);
        $reader = new \setasign\Fpdi\Fpdi();
        $pages = $reader->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($bytes));
        $orientations = [];
        for ($page = 1; $page <= $pages; $page++) {
            $size = $reader->getTemplateSize($reader->importPage($page));
            $orientations[] = $size['orientation'];
        }
        $this->assertContains('P', $orientations);
        $this->assertContains('L', $orientations);
    }
}

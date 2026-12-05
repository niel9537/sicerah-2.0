<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PasadaService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PasadaIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.pasada.cache_store' => 'array']);
        Http::preventStrayRequests();
        $this->withoutVite();
    }

    public function test_wilayah_catalog_and_table_exclude_other_districts(): void
    {
        Http::fake([
            PasadaService::API.'/tabel-sektoral-builders/filter/wilayah/1225*' => Http::response(['data' => [
                ['id' => 2108, 'nama_tabel' => 'Kematian Bayi Menurut Kabupaten/Kota di Sumatera Utara'],
                ['id' => 2200, 'nama_tabel' => 'Kematian Bayi di Kabupaten Toba'],
            ]]),
            PasadaService::API.'/tabel-sektoral-builders/data/2108' => Http::response(['data' => [
                'is_gis' => true,
                'jsonData' => [
                    'fields' => ['kode_wilayah_dagri', 'nama_wilayah', 'Jumlah_2025'],
                    'data' => [
                        ['kode_wilayah_dagri' => '12.25', 'nama_wilayah' => 'KABUPATEN NIAS BARAT', 'Jumlah_2025' => '18'],
                        ['kode_wilayah_dagri' => '12.12', 'nama_wilayah' => 'Kabupaten Deli Serdang', 'Jumlah_2025' => '99'],
                        ['kode_wilayah_dagri' => '12.25', 'nama_wilayah' => 'Kabupaten Toba', 'Jumlah_2025' => '17'],
                    ],
                ],
            ]]),
        ]);

        $this->get(route('pasada.index'))->assertOk()->assertSee('Kematian Bayi Menurut Kabupaten/Kota')
            ->assertDontSee('Kematian Bayi di Kabupaten Toba');
        $this->get(route('pasada.table', ['nias-barat', 2108]))->assertOk()
            ->assertSee('KABUPATEN NIAS BARAT')->assertSee('>18<', false)
            ->assertDontSee('Kabupaten Deli Serdang')->assertDontSee('Kabupaten Toba')->assertDontSee('>99<', false);
        $this->get(route('pasada.table', ['nias-barat', 2200]))->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_publications_are_scoped_and_last_snapshot_survives_an_outage(): void
    {
        Http::fake([PasadaService::API.'/publikasis*' => Http::sequence()->push(['data' => [
            ['id' => 31, 'nama_publikasi' => 'Profil Kesehatan Sumatera Utara'],
            ['id' => 32, 'nama_publikasi' => 'Profil Kesehatan Nias Barat'],
            ['id' => 33, 'nama_publikasi' => 'Profil Kesehatan Kota Medan', 'organisasi' => ['nama' => 'Provinsi Sumatera Utara']],
        ]])->pushStatus(503)]);
        $url = route('pasada.index', ['wilayah' => 'sumut', 'kategori' => 'publikasi']);

        $this->get($url)->assertOk()->assertSee('Profil Kesehatan Sumatera Utara')
            ->assertDontSee('Profil Kesehatan Nias Barat')->assertDontSee('Profil Kesehatan Kota Medan');
        $this->get(route('pasada.index', ['kategori' => 'publikasi']))->assertOk()->assertSee('Profil Kesehatan Nias Barat');
        $this->travel(16)->minutes();
        $this->get($url)->assertOk()->assertSee('Salinan terakhir dari PASADA')->assertSee('Profil Kesehatan Sumatera Utara');
        Http::assertSentCount(2);
    }

    public function test_only_super_admin_can_refresh_the_pasada_catalog(): void
    {
        Http::fake([PasadaService::API.'/publikasis*' => Http::response(['data' => []])]);
        $url = route('cms.pasada.refresh');
        $this->actingAs(new User(['role' => User::ROLE_OPERATOR_OPD]))
            ->post($url, ['feed' => 'publikasi'])->assertForbidden();
        Http::assertNothingSent();

        $this->actingAs(new User(['role' => User::ROLE_SUPER_ADMIN]))
            ->post($url, ['feed' => 'publikasi'])->assertRedirect(route('cms.pasada.index'))->assertSessionHas('success');
        Http::assertSentCount(1);
    }
}

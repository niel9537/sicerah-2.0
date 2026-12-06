<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Models\{User,Opd,RenjaDocument};
class QuarterlyReportTest extends TestCase
{
    use DatabaseTransactions;
    public function test_report_access_and_empty_submission_are_protected():void
    {
        $opd=Opd::whereNotNull('nama')->firstOrFail();
        $other=Opd::where('id','!=',$opd->id)->firstOrFail();
        $operator=User::factory()->create(['role'=>'operator_opd','opd_id'=>$opd->id]);
        $document=RenjaDocument::create(['opd_id'=>$other->id,'year'=>2026,'title'=>'Evaluasi','provenance'=>['type'=>'quarterly'],'content'=>['rows'=>[]]]);
        $this->actingAs($operator)->get(route('quarterly.show',$document))->assertForbidden();
        $this->post(route('quarterly.submit',$document),['confirmed'=>1])->assertForbidden();
        $document->update(['opd_id'=>$opd->id]);
        $this->post(route('quarterly.submit',$document),['confirmed'=>1])->assertStatus(422);
        $document->update(['content'=>['rows'=>[['nama'=>'Contoh evaluasi']]]]);
        $this->post(route('quarterly.submit',$document),['confirmed'=>1])->assertRedirect();
        $this->assertSame('submitted',$document->fresh()->status);
        $admin=User::factory()->create(['role'=>'admin_bappeda']);
        $this->actingAs($admin)->get(route('quarterly.index'))->assertOk()->assertSee('Evaluasi');
    }
}

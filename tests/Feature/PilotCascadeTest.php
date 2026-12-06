<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\Program;
class PilotCascadeTest extends TestCase
{
    public function test_cascade_reads_existing_hierarchy_and_facts():void
    {
        $program=Program::whereHas('kegiatans')->firstOrFail();
        $this->get(route('pilot.public.index'))->assertOk()->assertSee('BERTALENTA')->assertSee('RPJMD NIAS BARAT');
        $response=$this->getJson(route('pilot.cascade.children',['level'=>'kegiatan','parent'=>$program->id]))->assertOk();
        foreach($response->json('items') as $row)$this->assertTrue($program->kegiatans()->whereKey($row['id'])->exists());
        $this->getJson(route('pilot.cascade.detail',['level'=>'program','id'=>$program->id,'year'=>2026,'quarter'=>3]))->assertOk()->assertJsonStructure(['name','budget'=>['target','indicative','actual'],'indicators','note']);
        $this->getJson(route('pilot.cascade.children',['level'=>'kegiatan']))->assertStatus(422);
        $this->getJson(route('pilot.cascade.detail',['level'=>'wrong','id'=>1,'year'=>2026,'quarter'=>9]))->assertStatus(422);
    }
}

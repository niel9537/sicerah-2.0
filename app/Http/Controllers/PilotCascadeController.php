<?php
namespace App\Http\Controllers;

use App\Models\{Program,Kegiatan,SubKegiatan};
use App\Services\{PlanningRegister,DevelopmentSynchronization,RpjmdContent};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PilotCascadeController extends Controller
{
    public function index(Request $request)
    {
        $themes=app(DevelopmentSynchronization::class)->themes(app(RpjmdContent::class)->get());
        return view('pilot-data.cascade',compact('themes'));
    }

    public function children(Request $request)
    {
        $input=$request->validate(['level'=>'required|in:program,kegiatan,subkegiatan','parent'=>'nullable|integer|min:1','q'=>'nullable|string|max:100','opd'=>'nullable|integer|exists:opd,id','kind'=>'nullable|in:all,priority']);
        $level=$input['level'];
        if($level!=='program')abort_unless(isset($input['parent']),422);
        $query=match($level){
            'program'=>Program::with('opd:id,nama')->withCount('kegiatans')->when($input['opd']??null,fn($q,$id)=>$q->where('opd_id',$id)),
            'kegiatan'=>Kegiatan::where('program_id',$input['parent'])->withCount('subKegiatans'),
            'subkegiatan'=>SubKegiatan::where('kegiatan_id',$input['parent']),
        };
        $references=collect(json_decode(file_get_contents(resource_path('data/pilot-priority-references.json')),true)['programs'])->keyBy('match_key');
        $key=fn($name)=>preg_replace('/[^a-z0-9]/','',strtolower($name));
        if($level==='program' && ($input['kind']??'all')==='priority'){
            $ids=Program::get(['id','nama'])->filter(fn($p)=>$references->has($key($p->nama)))->pluck('id');
            $query->whereIn('id',$ids);
        }
        $rows=$query->when($input['q']??null,fn($q,$term)=>$q->where(fn($q)=>$q->where('nama','like','%'.$term.'%')->orWhere('kode','like','%'.$term.'%')))->orderBy('kode')->orderBy('id')->paginate(18);
        return response()->json(['items'=>$rows->getCollection()->map(fn($row)=>['id'=>$row->id,'code'=>$row->kode,'name'=>$row->nama,'level'=>$level,'opd'=>$level==='program'?$row->opd?->nama:null,'priority_reference'=>$level==='program'?$references->get($key($row->nama)):null,'children'=>$row->kegiatans_count??$row->sub_kegiatans_count??0]),'page'=>$rows->currentPage(),'last_page'=>$rows->lastPage(),'total'=>$rows->total()]);
    }

    public function detail(Request $request,PlanningRegister $register)
    {
        $input=$request->validate(['level'=>'required|in:program,kegiatan,subkegiatan','id'=>'required|integer|min:1','year'=>'required|integer|between:2025,2030','quarter'=>'required|integer|between:1,4']);
        $model=match($input['level']){'program'=>Program::class,'kegiatan'=>Kegiatan::class,'subkegiatan'=>SubKegiatan::class};
        $item=$model::findOrFail($input['id']);$year=(int)$input['year'];$quarter=(int)$input['quarter'];
        $scope=DB::table('planning_scopes')->where($input['level'].'_id',$item->id)->value('id');
        $document=$register->documentForQuarter($year,$quarter);
        $indicators=$scope?DB::table('planning_indicators')->where('scope_id',$scope)->orderBy('name')->get():collect();
        $performance=$register->performance($indicators->pluck('id'),$document,$year);
        $finance=$register->finance(collect([$scope])->filter(),$document,$year)->get($scope,collect());
        $fact=fn($f)=>$f?['value'=>$f->value_status==='reported'?$f->value:null,'status'=>$f->value_status,'file'=>$f->filename??null,'sheet'=>$f->sheet??null,'row'=>$f->row_number??null,'quarter'=>$f->quarter]:null;
        return response()->json(['name'=>$item->nama,'code'=>$item->kode,'year'=>$year,'quarter'=>$quarter,
            'budget'=>['target'=>$fact($finance->get('rkpd_target:0')),'indicative'=>$fact($finance->get('indicative:0')),'actual'=>$fact($finance->get('cumulative:'.$quarter))],
            'indicators'=>$indicators->map(function($indicator)use($performance,$quarter,$fact,$register){
                $facts=$performance->get($indicator->id,collect());$target=$facts->get('rkpd_target:0');$actual=$register->cumulative($facts,$quarter,$indicator->aggregation);
                return ['name'=>$indicator->name,'unit'=>$indicator->unit,'direction'=>$indicator->direction,'target'=>$fact($target),'renstra'=>$fact($facts->get('renstra_target:0')),'actual'=>$fact($actual),'achievement'=>$register->achievement($target,$actual,$indicator->direction)];
            }),'note'=>'Nilai berasal dari register database. Angka indikatif Renstra dibedakan dari target RKPD. Data kosong/belum dilaporkan tidak dianggap nol.']);
    }
}

<?php
namespace App\Http\Controllers;

use App\Models\{RenjaDocument,Opd,EvaluasiRenja};
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class QuarterlyReportController extends Controller
{
    private function access(Request $request, RenjaDocument $document): void
    {
        abort_unless(($document->provenance['type']??'')==='quarterly',404);
        abort_if($request->user()->isOperator() && (int)$request->user()->opd_id!==(int)$document->opd_id,403);
    }
    public function index(Request $request)
    {
        $reports=RenjaDocument::where('provenance->type','quarterly')->when($request->user()->isOperator(),fn($q)=>$q->where('opd_id',$request->user()->opd_id))->with('opd')->latest()->paginate(20);
        $opds=app(\App\Services\OpdDirectory::class)->options($request->user());
        return view('quarterly.index',compact('reports','opds'));
    }
    public function store(Request $request)
    {
        $data=$request->validate(['opd_id'=>'required|integer|exists:opd,id','year'=>'required|integer|between:2020,2100','quarter'=>'required|integer|between:1,4','signer'=>'required|string|max:255','nip'=>'required|string|max:100','analysis'=>'nullable|string|max:10000']);
        abort_if($request->user()->isOperator() && (int)$request->user()->opd_id!==(int)$data['opd_id'],403);
        $rows=EvaluasiRenja::with('subKegiatan')->whereHas('subKegiatan.kegiatan.program',fn($q)=>$q->where('opd_id',$data['opd_id']))->whereHas('periode',fn($q)=>$q->where('tahun',$data['year'])->where('triwulan',$data['quarter']))->get()->map(fn($row)=>$row->only(['target_fisik','realisasi_fisik','target_keuangan','realisasi_keuangan','analisis','kendala','solusi','tindak_lanjut'])+['kode'=>$row->subKegiatan?->kode,'nama'=>$row->subKegiatan?->nama])->all();
        $document=RenjaDocument::create(['opd_id'=>$data['opd_id'],'year'=>$data['year'],'title'=>'Evaluasi Renja Triwulan '.$data['quarter'].' Tahun '.$data['year'],'content'=>['rows'=>$rows,'signer'=>$data['signer'],'nip'=>$data['nip'],'analysis'=>$data['analysis']??'','quarter'=>$data['quarter']],'provenance'=>['type'=>'quarterly','generated_at'=>now()->toIso8601String(),'source'=>'Entri evaluasi Renja sesuai OPD dan periode'],'updated_by'=>$request->user()->id]);
        return redirect()->route('quarterly.show',$document);
    }
    public function show(Request $request,RenjaDocument $document)
    {
        $this->access($request,$document);
        return view('quarterly.show',compact('document'));
    }
    public function worksheet(Request $request,RenjaDocument $document)
    {
        $this->access($request,$document);
        $data=$document->content['worksheet']??app(\App\Services\Form81DataService::class)->build($document->year,$document->opd_id,false);
        return view('quarterly.worksheet',compact('document','data'));
    }
    public function saveWorksheet(Request $request,RenjaDocument $document)
    {
        $this->access($request,$document);
        abort_unless($document->status==='draft',409,'Laporan terkirim tidak dapat diubah.');
        $input=$request->validate(['revision'=>'required|integer','rows'=>'required|array|max:3000','rows.*'=>'array','rows.*.*'=>'nullable|numeric|between:0,9999999999999']);
        $data=$document->content['worksheet']??app(\App\Services\Form81DataService::class)->build($document->year,$document->opd_id,false);
        $quarter=(int)$document->content['quarter'];
        foreach($data['rows'] as $index=>&$row){
            foreach(['target_k','target_rp','tw_'.$quarter.'_k','tw_'.$quarter.'_rp'] as $field){
                if(array_key_exists($field,$input['rows'][$index]??[]))$row[$field]=$input['rows'][$index][$field]===null?null:(float)$input['rows'][$index][$field];
            }
            $row['real_rp']=collect(range(1,$quarter))->map(fn($q)=>$row['tw_'.$q.'_rp']??null)->filter(fn($v)=>$v!==null)->sum();
            // Performance is not safely additive for every indicator; retain only the selected quarter.
            $row['real_k']=$row['tw_'.$quarter.'_k']??null;
            $row['pct_k']=($row['target_k']??0)>0 && $row['real_k']!==null?100*$row['real_k']/$row['target_k']:null;
            $row['pct_rp']=($row['target_rp']??0)>0?100*$row['real_rp']/$row['target_rp']:null;
        }unset($row);
        $content=$document->content;$content['worksheet']=$data;
        $changed=RenjaDocument::whereKey($document->id)->where('status','draft')->where('revision',$input['revision'])->update(['content'=>json_encode($content),'revision'=>$input['revision']+1,'updated_by'=>$request->user()->id,'updated_at'=>now()]);
        abort_unless($changed,409,'Versi dokumen berubah. Muat ulang sebelum menyimpan.');
        return back()->with('success','Isian triwulan tersimpan pada dokumen evaluasi.');
    }
    public function export(Request $request,RenjaDocument $document,string $format)
    {
        $this->access($request,$document);
        $data=$document->content['worksheet']??app(\App\Services\Form81DataService::class)->build($document->year,$document->opd_id,false);
        $name='Evaluasi-Renja-'.$document->id;
        if($format==='xlsx')return response()->download(app(\App\Exports\Form81ExcelExporter::class)->export($data),$name.'.xlsx')->deleteFileAfterSend(true);
        if($format==='pdf')return Pdf::loadView('form81.pdf',compact('data','document'))->setPaper('a3','landscape')->download($name.'.pdf');
        abort_unless($format==='docx',404);
        $headers=['Kode','Program / kegiatan / subkegiatan','Indikator','Target K','Target Rp','TW I K','TW I Rp','TW II K','TW II Rp','TW III K','TW III Rp','TW IV K','TW IV Rp','Capaian K','Capaian Rp'];
        $rows=array_map(fn($r)=>array_map(fn($k)=>(string)($r[$k]??''),['kode','uraian','indikator','target_k','target_rp','tw_1_k','tw_1_rp','tw_2_k','tw_2_rp','tw_3_k','tw_3_rp','tw_4_k','tw_4_rp','pct_k','pct_rp']),$data['rows']);
        $copy=clone $document;$sections=[];foreach(config('renja.sections') as $key=>$_)$sections[$key]=['text'=>'','tables'=>[]];
        $sections['2.1']=['text'=>$document->content['analysis']??'','tables'=>[['title'=>$document->title,'headers'=>$headers,'rows'=>$rows]]];
        $copy->content=['preface'=>$document->title,'signer'=>$document->content['signer'],'signer_nip'=>$document->content['nip'],'sections'=>$sections];
        return response()->download(app(\App\Services\RenjaWordExporter::class)->exportEvaluation($document,['title'=>$document->title,'headers'=>$headers,'rows'=>$rows]),$name.'.docx')->deleteFileAfterSend(true);
    }
    public function submit(Request $request,RenjaDocument $document)
    {
        $this->access($request,$document);
        abort_unless($document->status==='draft',409);
        abort_unless(count($document->content['rows']??[])>0 || count($document->content['worksheet']['rows']??[])>0,422,'Laporan tanpa data evaluasi tidak dapat dikirim.');
        $request->validate(['confirmed'=>'accepted']);
        $document->update(['status'=>'submitted','updated_by'=>$request->user()->id,'provenance'=>array_merge($document->provenance,['submitted_at'=>now()->toIso8601String(),'submitted_by'=>$request->user()->id])]);
        return back()->with('success','Laporan dikirim dan tersedia pada daftar evaluasi Bappeda.');
    }
    public function pdf(Request $request,RenjaDocument $document)
    {
        $this->access($request,$document);
        return Pdf::loadView('quarterly.print',compact('document'))->setPaper('a4','landscape')->download('Evaluasi-Renja-'.$document->id.'.pdf');
    }
}

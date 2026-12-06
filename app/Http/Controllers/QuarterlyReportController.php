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
    public function submit(Request $request,RenjaDocument $document)
    {
        $this->access($request,$document);
        abort_unless($document->status==='draft',409);
        abort_unless(count($document->content['rows']??[])>0,422,'Laporan tanpa data evaluasi tidak dapat dikirim.');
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

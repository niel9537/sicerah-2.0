<?php

namespace App\Http\Controllers;

use App\Http\Requests\Program\StoreProgramRequest;
use App\Http\Requests\Program\UpdateProgramRequest;
use App\Models\Opd;
use App\Models\Program;
use App\Models\SasaranPd;
use App\Models\Urusan;
use App\Traits\HasFlashMessage;
use App\Traits\LogsAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProgramController extends Controller
{
    use HasFlashMessage, LogsAudit;

    public function index(Request $request): View
    {
        $q       = trim((string) $request->input('q'));
        $opdId   = $request->input('opd_id');
        $urusanId= $request->input('urusan_id');

        $items = Program::query()
            ->with(['urusan', 'opd', 'sasaranPd'])
            ->withCount('kegiatans')
            ->when($q !== '', fn ($query) => $query->where(fn ($search) => $search->where('nama', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%")))
            ->when($opdId, fn ($query) => $query->where('opd_id', $opdId))
            ->when($urusanId, fn ($query) => $query->where('urusan_id', $urusanId))
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        $opdList    = app(\App\Services\OpdDirectory::class)->options();
        $urusanList = Urusan::orderBy('nama')->get();
        $sasaranList= SasaranPd::orderBy('nama')->get();

        return view('master.program.index', compact('items', 'q', 'opdId', 'urusanId', 'opdList', 'urusanList', 'sasaranList'));
    }

    public function store(StoreProgramRequest $request): RedirectResponse
    {
        $program = Program::create($request->validated());
        $this->logAudit('create', $program);

        return $this->redirectSuccess('program.index', 'Data Program berhasil ditambahkan.');
    }

    public function update(UpdateProgramRequest $request, Program $program): RedirectResponse
    {
        $data = $request->validated();
        if ($program->fill($data)->isDirty(['kode', 'urusan_id', 'opd_id'])
            && DB::table('planning_scopes')->where('program_id', $program->id)->exists()) {
            return $this->flashError('Kode, bidang urusan, dan SKPD program ini terikat pada dokumen perencanaan.');
        }
        $dataLama = $program->getOriginal();
        $program->save();
        $this->logAudit('update', $program, $dataLama);

        return $this->redirectSuccess('program.index', 'Data Program berhasil diperbarui.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        if ($program->kegiatans()->exists() || DB::table('planning_scopes')->where('program_id', $program->id)->exists()) {
            return $this->flashError('Program masih digunakan oleh kegiatan atau dokumen perencanaan.');
        }

        $dataLama = $program->getOriginal();
        $program->delete();
        $this->logAudit('delete', $program, $dataLama);

        return $this->redirectSuccess('program.index', 'Data Program berhasil dihapus.');
    }
}

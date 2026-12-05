<?php

namespace App\Http\Controllers;

use App\Http\Requests\Kegiatan\StoreKegiatanRequest;
use App\Http\Requests\Kegiatan\UpdateKegiatanRequest;
use App\Models\Kegiatan;
use App\Models\Program;
use App\Traits\HasFlashMessage;
use App\Traits\LogsAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KegiatanController extends Controller
{
    use HasFlashMessage, LogsAudit;

    public function index(Request $request): View
    {
        $q        = trim((string) $request->input('q'));
        $programId= $request->input('program_id');

        $items = Kegiatan::query()
            ->with('program.opd')
            ->withCount('subKegiatans')
            ->when($q !== '', fn ($query) => $query->where(fn ($search) => $search->where('nama', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%")))
            ->when($programId, fn ($query) => $query->where('program_id', $programId))
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        $programList = Program::with('opd')->orderBy('nama')->get();

        return view('master.kegiatan.index', compact('items', 'q', 'programId', 'programList'));
    }

    public function store(StoreKegiatanRequest $request): RedirectResponse
    {
        $kegiatan = Kegiatan::create($request->validated());
        $this->logAudit('create', $kegiatan);

        return $this->redirectSuccess('kegiatan.index', 'Data Kegiatan berhasil ditambahkan.');
    }

    public function update(UpdateKegiatanRequest $request, Kegiatan $kegiatan): RedirectResponse
    {
        $kegiatan->fill($request->validated());
        if ($kegiatan->isDirty(['kode', 'program_id']) && DB::table('planning_scopes')->where('kegiatan_id', $kegiatan->id)->exists()) {
            return $this->flashError('Kode dan program induk kegiatan ini terikat pada dokumen perencanaan.');
        }
        $dataLama = $kegiatan->getOriginal();
        $kegiatan->save();
        $this->logAudit('update', $kegiatan, $dataLama);

        return $this->redirectSuccess('kegiatan.index', 'Data Kegiatan berhasil diperbarui.');
    }

    public function destroy(Kegiatan $kegiatan): RedirectResponse
    {
        if ($kegiatan->subKegiatans()->exists() || DB::table('planning_scopes')->where('kegiatan_id', $kegiatan->id)->exists()) {
            return $this->flashError('Kegiatan masih digunakan oleh subkegiatan atau dokumen perencanaan.');
        }

        $dataLama = $kegiatan->getOriginal();
        $kegiatan->delete();
        $this->logAudit('delete', $kegiatan, $dataLama);

        return $this->redirectSuccess('kegiatan.index', 'Data Kegiatan berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CitizenProposal;
use App\Models\CitizenProposalComment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CitizenProposalAdminController extends Controller
{
    public function index()
    {
        return view('citizen.admin', [
            'proposals' => CitizenProposal::select(['id', 'title', 'category', 'description', 'latitude', 'longitude', 'name', 'village', 'district', 'status', 'created_at'])->latest()->paginate(20),
            'comments' => CitizenProposalComment::with('proposal:id,title')->latest()->limit(50)->get(),
        ]);
    }

    public function proposal(Request $request, CitizenProposal $proposal)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['pending', 'published', 'rejected'])]]);
        $proposal->update($data);
        return back()->with('success', 'Status usulan diperbarui.');
    }

    public function comment(Request $request, CitizenProposalComment $comment)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['pending', 'published', 'rejected'])]]);
        $comment->update($data);
        return back()->with('success', 'Status komentar diperbarui.');
    }
}

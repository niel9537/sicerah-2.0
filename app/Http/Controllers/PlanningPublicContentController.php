<?php

namespace App\Http\Controllers;

use App\Services\PlanningRegister;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlanningPublicContentController extends Controller
{
    public function edit(PlanningRegister $register): View
    {
        return view('planning.public-content', ['content' => $register->publicContent()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $fields = $request->validate(['title' => 'required|string|max:120', 'body' => 'required|string|max:1000']);
        DB::table('planning_public_content')->upsert([['id' => 1] + $fields + ['created_at' => now(), 'updated_at' => now()]],
            ['id'], ['title', 'body', 'updated_at']);

        return back()->with('success', 'Ringkasan perencanaan pada beranda telah diperbarui.');
    }
}

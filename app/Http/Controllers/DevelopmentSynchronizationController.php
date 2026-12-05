<?php

namespace App\Http\Controllers;

use App\Services\DevelopmentSynchronization;
use App\Services\RpjmdContent;
use Illuminate\View\View;

class DevelopmentSynchronizationController extends Controller
{
    public function __invoke(DevelopmentSynchronization $synchronization, RpjmdContent $content): View
    {
        $rpjmd = $content->get();
        $themes = $synchronization->themes($rpjmd);

        return view('sinkronisasi.index', compact('themes', 'rpjmd'));
    }
}

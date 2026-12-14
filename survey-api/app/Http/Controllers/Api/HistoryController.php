<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\SetupHistory;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function login(Request $r)
    {
        $q = LoginHistory::with('user')->latest('id');
        if ($r->filled('event')) $q->where('event', $r->event);
        if ($s = $r->search) $q->where(fn($w) => $w->where('email', 'like', "%$s%")->orWhere('ip_address', 'like', "%$s%"));
        return $q->paginate((int) $r->input('per_page', 15));
    }

    public function setup(Request $r)
    {
        $q = SetupHistory::with('user')->latest('id');
        if ($r->filled('module')) $q->where('module', $r->module);
        if ($r->filled('action')) $q->where('action', $r->action);
        if ($s = $r->search) $q->whereHas('user', fn($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
        return $q->paginate((int) $r->input('per_page', 15));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $modul = trim((string) $request->input('modul', ''));
        $tanggal = trim((string) $request->input('tanggal', ''));

        $logs = ActivityLog::query()
            ->with('user')
            ->when($modul !== '', fn ($query) => $query->where('modul', $modul))
            ->when($tanggal !== '', fn ($query) => $query->whereDate('created_at', $tanggal))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $moduls = ActivityLog::query()
            ->distinct()
            ->orderBy('modul')
            ->pluck('modul');

        return view('admin.activity_log.index', compact('logs', 'moduls', 'modul', 'tanggal'));
    }
}

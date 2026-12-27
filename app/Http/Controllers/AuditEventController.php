<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditEventController extends Controller
{
    public function index(Request $request): View
    {
        $events = AuditEvent::query()
            ->with('actor')
            ->when($request->filled('action'), fn ($query) => $query->where('action', 'like', '%'.$request->string('action')->trim().'%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('audit.index', ['events' => $events]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlaybackIssue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlaybackIssueController extends Controller
{
    public function index(): View
    {
        return view('media-issues.index', [
            'issues' => PlaybackIssue::with(['movie:id,title,slug', 'member:id,name,username', 'resolver:id,name'])
                ->latest()->paginate(30),
        ]);
    }

    public function resolve(Request $request, int $id): RedirectResponse
    {
        $issue = PlaybackIssue::findOrFail($id);
        $issue->update([
            'status' => 'resolved',
            'resolved_by' => $request->user('admin')->id,
            'resolved_at' => now(),
        ]);

        return back()->with('success', 'บันทึกสถานะปัญหาเป็นแก้ไขแล้ว');
    }
}

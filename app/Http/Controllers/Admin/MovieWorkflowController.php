<?php

namespace App\Http\Controllers\Admin;

use App\Models\Movie;
use App\Models\MovieStatusAudit;
use App\Services\SeriesJeenSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MovieWorkflowController
{
    public function bulkPublish(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'movie_ids' => ['required', 'array', 'min:1', 'max:100'],
            'movie_ids.*' => ['required', 'integer', 'distinct'],
        ], ['required' => 'กรุณาเลือกรายการอย่างน้อยหนึ่งรายการ']);

        $published = 0;
        $skipped = 0;
        DB::transaction(function () use ($data, &$published, &$skipped, $request): void {
            $movies = Movie::withTrashed()->whereIn('id', array_map('intval', $data['movie_ids']))->lockForUpdate()->get()->keyBy('id');
            foreach (array_map('intval', $data['movie_ids']) as $id) {
                $movie = $movies->get($id);
                if (!$movie || $movie->trashed() || $movie->status !== 'draft') {
                    $skipped++;
                    continue;
                }
                $from = $movie->status;
                $movie->status = 'published';
                $movie->save();
                MovieStatusAudit::create([
                    'movie_id' => $movie->id,
                    'admin_id' => $request->user('admin')?->id,
                    'from_status' => $from,
                    'to_status' => 'published',
                    'reason' => 'admin_bulk_publish',
                ]);
                $published++;
            }
        });

        return redirect()->to(route_path('movies.index'))->with('success', "เผยแพร่ {$published} รายการแล้ว".($skipped ? " ข้าม {$skipped} รายการที่ไม่ใช่ฉบับร่าง/ถูกลบ" : ''));
    }

    public function refreshMedia(int $id, SeriesJeenSyncService $sync): RedirectResponse
    {
        $run = $sync->runWithLock($id, 'admin');
        if ($run === null) {
            return redirect()->to(route_path('movies.index'))->with('error', 'มีงาน refresh รายการนี้กำลังทำงานอยู่ กรุณาลองใหม่');
        }

        return redirect()->to(route_path('movies.index'))->with(
            $run->items_failed === 0 ? 'success' : 'error',
            $run->items_failed === 0 ? 'refresh poster/episode links สำเร็จ' : 'refresh ไม่สำเร็จ: '.$run->error_summary,
        );
    }
}

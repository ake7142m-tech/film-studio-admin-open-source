<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Member;
use App\Models\Movie;
use App\Models\PlaybackIssue;
use App\Models\SubscriptionPayment;
use App\Models\SyncRun;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $role = request()->user('admin')->role;
        $stats = [];
        if ($role === 'owner') {
            $stats[] = ['label' => 'ผู้ดูแลระบบ', 'count' => Admin::count(), 'route' => 'admins.index'];
        }
        $stats = [
            ...$stats,
            ['label' => 'หนังทั้งหมด', 'count' => Movie::count(), 'route' => 'movies.index'],
            ['label' => 'เผยแพร่แล้ว', 'count' => Movie::where('status', 'published')->count(), 'route' => 'movies.index', 'params' => ['status' => 'published']],
            ['label' => 'ฉบับร่าง', 'count' => Movie::where('status', 'draft')->count(), 'route' => 'movies.index', 'params' => ['status' => 'draft']],
            ['label' => 'เก็บถาวร', 'count' => Movie::where('status', 'archived')->count(), 'route' => 'movies.index', 'params' => ['status' => 'archived']],
            ['label' => 'หมวดหมู่หนัง', 'count' => Category::count(), 'route' => 'genres.index'],
        ];
        if (in_array($role, ['owner', 'content_manager'], true)) {
            $stats[] = ['label' => 'ปัญหาวิดีโอที่รอตรวจสอบ', 'count' => PlaybackIssue::where('status', 'open')->count(), 'route' => 'media-issues.index'];
        }
        if (in_array($role, ['owner', 'billing_manager'], true)) {
            $stats[] = ['label' => 'สมาชิก', 'count' => Member::count(), 'route' => 'members.index'];
            $stats[] = ['label' => 'รอตรวจสอบค่าสมาชิก', 'count' => SubscriptionPayment::where('status', 'pending')->count(), 'route' => 'subscription-payments.index'];
            $stats[] = ['label' => 'ยอดชำระเดือนนี้ (บาท)', 'count' => (int) SubscriptionPayment::where('status', 'approved')
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount')];
        }

        return view('dashboard', [
            'stats' => $stats,
            'latestSyncRun' => SyncRun::latest('id')->first(),
            'latestMovies' => Movie::with('category')->latest('id')->limit(8)->get(),
        ]);
    }
}

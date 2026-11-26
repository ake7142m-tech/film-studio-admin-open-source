<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Member;
use App\Models\Movie;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('dashboard', [
            'stats' => [
                ['label' => 'ผู้ดูแลระบบ', 'count' => Admin::count(), 'route' => 'admins.index'],
                ['label' => 'หนังทั้งหมด', 'count' => Movie::count(), 'route' => 'movies.index'],
                ['label' => 'เผยแพร่แล้ว', 'count' => Movie::where('status', 'published')->count(), 'route' => 'movies.index', 'params' => ['status' => 'published']],
                ['label' => 'ฉบับร่าง', 'count' => Movie::where('status', 'draft')->count(), 'route' => 'movies.index', 'params' => ['status' => 'draft']],
                ['label' => 'เก็บถาวร', 'count' => Movie::where('status', 'archived')->count(), 'route' => 'movies.index', 'params' => ['status' => 'archived']],
                ['label' => 'หมวดหมู่หนัง', 'count' => Category::count(), 'route' => 'genres.index'],
                ['label' => 'สมาชิก', 'count' => Member::count(), 'route' => 'members.index'],
            ],
            'latestMovies' => Movie::with('category')->latest('id')->limit(8)->get(),
        ]);
    }
}

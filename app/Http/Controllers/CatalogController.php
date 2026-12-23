<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Movie;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:140'],
        ]);
        $movies = Movie::with('category')
            ->where('status', 'published')
            ->when(!empty($validated['q']), function ($query) use ($validated): void {
                $like = '%'.addcslashes($validated['q'], '%_\\').'%';
                $query->where(fn ($builder) => $builder->where('title', 'like', $like)->orWhere('overview', 'like', $like));
            })
            ->when(!empty($validated['genre']), fn ($query) => $query->whereHas(
                'category',
                fn ($category) => $category->where('slug', $validated['genre'])->where('is_active', true),
            ))
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('published_at')
            ->paginate(24)->withQueryString();

        return view('catalog.index', [
            'movies' => $movies,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'query' => $validated['q'] ?? '',
            'genre' => $validated['genre'] ?? '',
        ]);
    }
}

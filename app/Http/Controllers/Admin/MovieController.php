<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\Category;
use App\Models\Movie;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class MovieController extends CrudController
{
    protected function model(): string { return Movie::class; }
    protected function prefix(): string { return 'movies'; }
    protected function title(): string { return 'คลังหนัง'; }
    protected function searchable(): array { return ['title', 'slug', 'overview']; }
    protected function with(): array { return ['category']; }

    protected function rowActions(): array
    {
        return [[
            'label' => 'Refresh poster/ตอน',
            'icon' => 'bi-arrow-clockwise',
            'class' => 'btn-outline-info',
            'route' => 'movies.refresh-media',
            'method' => 'post',
            'confirm' => 'ยืนยัน refresh poster และลิงก์ตอนจาก SeriesJeen?',
            'when' => fn (Movie $row): bool => filled($row->external_id) && filled($row->source_api),
        ]];
    }

    protected function columns(): array
    {
        return [
            ['key' => 'poster_path', 'label' => 'โปสเตอร์', 'type' => 'image'],
            ['key' => 'title', 'label' => 'ชื่อหนัง'],
            ['key' => 'category.name', 'label' => 'หมวดหมู่'],
            ['key' => 'release_date', 'label' => 'วันฉาย', 'type' => 'date'],
            ['key' => 'status', 'label' => 'สถานะ', 'type' => 'movie_status'],
            ['key' => 'is_featured', 'label' => 'แนะนำ', 'type' => 'featured'],
        ];
    }

    protected function filters(): array
    {
        return [
            'status' => ['label' => 'ทุกสถานะ', 'options' => [
                'draft' => 'ฉบับร่าง', 'published' => 'เผยแพร่', 'archived' => 'เก็บถาวร',
            ]],
            'category_id' => ['label' => 'ทุกหมวดหมู่', 'options' => Category::orderBy('name')->pluck('name', 'id')->all()],
        ];
    }

    protected function scope($query, Request $request)
    {
        if (in_array($request->query('status'), ['draft', 'published', 'archived'], true)) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('category_id') && ctype_digit((string) $request->query('category_id'))) {
            $query->where('category_id', (int) $request->query('category_id'));
        }
        return $query;
    }

    protected function fields(?int $id = null): array
    {
        return [
            'title' => ['label' => 'ชื่อหนัง', 'type' => 'text', 'rules' => ['required', 'string', 'min:1', 'max:200']],
            'slug' => ['label' => 'Slug สำหรับ URL', 'type' => 'text',
                'help' => 'ใช้ตัวอักษรภาษาอังกฤษ ตัวเลข และขีดกลาง เช่น midnight-river',
                'rules' => ['required', 'alpha_dash', 'max:220', Rule::unique('movies', 'slug')->ignore($id)]],
            'category_id' => ['label' => 'หมวดหมู่หนัง', 'type' => 'select',
                'options' => Category::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
                'rules' => ['nullable', Rule::exists('categories', 'id')->where('is_active', true)]],
            'overview' => ['label' => 'เรื่องย่อ', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:10000']],
            'poster_path' => ['label' => 'โปสเตอร์ (JPG/PNG/WebP, ไม่เกิน 5MB)', 'type' => 'image'],
            'backdrop_path' => ['label' => 'ภาพปกแนวนอน (JPG/PNG/WebP, ไม่เกิน 5MB)', 'type' => 'image'],
            'release_date' => ['label' => 'วันเข้าฉาย', 'type' => 'date', 'rules' => ['nullable', 'date']],
            'duration_minutes' => ['label' => 'ความยาว (นาที)', 'type' => 'number', 'step' => '1',
                'rules' => ['nullable', 'integer', 'min:1', 'max:600']],
            'age_rating' => ['label' => 'เรตอายุ', 'type' => 'select', 'default' => 'ทั่วไป', 'options' => [
                'ทั่วไป' => 'ทั่วไป', '13+' => '13+', '15+' => '15+', '18+' => '18+',
            ], 'rules' => ['required', Rule::in(['ทั่วไป', '13+', '15+', '18+'])]],
            'language' => ['label' => 'ภาษาเสียง', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:50']],
            'trailer_url' => ['label' => 'ลิงก์ตัวอย่างหนัง', 'type' => 'url', 'rules' => ['nullable', 'url', 'max:2048']],
            'playback_url' => ['label' => 'ลิงก์เล่นหนัง (ภายใน)', 'type' => 'url',
                'help' => 'เก็บสำหรับผู้ดูแลระบบเท่านั้น จะไม่ถูกส่งออกผ่าน Movie API',
                'rules' => ['nullable', 'url', 'max:2048']],
            'episodes' => ['label' => 'ตอนและคำบรรยาย (JSON)', 'type' => 'json',
                'help' => 'ตัวอย่าง: [{"id":"ep-1","number":1,"title":"ตอนที่ 1","video_url":"https://cdn.example/video.m3u8","subtitles":[{"url":"https://cdn.example/th.vtt","language":"th","label":"ไทย","default":true}]}]',
                'default' => '[]', 'rules' => ['nullable', 'json', 'max:1000000']],
            'status' => ['label' => 'สถานะ', 'type' => 'select', 'default' => 'draft', 'options' => [
                'draft' => 'ฉบับร่าง', 'published' => 'เผยแพร่', 'archived' => 'เก็บถาวร',
            ], 'rules' => ['required', Rule::in(['draft', 'published', 'archived'])]],
            'is_featured' => ['label' => 'หนังแนะนำ', 'type' => 'select', 'default' => '0', 'options' => [
                '0' => 'ไม่แนะนำ', '1' => 'แนะนำ',
            ], 'rules' => ['required', 'boolean']],
            'sort_order' => ['label' => 'ลำดับแสดงผล', 'type' => 'number', 'step' => '1', 'default' => 0,
                'rules' => ['required', 'integer', 'min:0', 'max:65535']],
        ];
    }

    protected function validated(Request $request, ?Model $row): array
    {
        $data = parent::validated($request, $row);
        if (!array_key_exists('episodes', $data) || $data['episodes'] === null) {
            return $data;
        }

        if (!array_is_list($data['episodes']) || count($data['episodes']) > 1000) {
            throw ValidationException::withMessages(['episodes' => 'ข้อมูลตอนต้องเป็นรายการ JSON และมีไม่เกิน 1,000 ตอน']);
        }

        foreach ($data['episodes'] as $index => $episode) {
            $validator = Validator::make(['episode' => $episode], [
                'episode' => ['required', 'array'],
                'episode.id' => ['nullable', 'string', 'max:100'],
                'episode.number' => ['nullable', 'integer', 'min:1'],
                'episode.title' => ['nullable', 'string', 'max:200'],
                'episode.video_url' => ['nullable', 'url', 'max:2048'],
                'episode.subtitles' => ['nullable', 'array', 'max:20'],
                'episode.subtitles.*.url' => ['required_with:episode.subtitles', 'url', 'max:2048'],
                'episode.subtitles.*.language' => ['required_with:episode.subtitles', 'string', 'max:12'],
                'episode.subtitles.*.label' => ['nullable', 'string', 'max:80'],
                'episode.subtitles.*.default' => ['nullable', 'boolean'],
            ]);

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    'episodes' => 'ข้อมูลตอนลำดับที่ '.($index + 1).' ไม่ถูกต้อง: '.$validator->errors()->first(),
                ]);
            }
        }

        return $data;
    }
}

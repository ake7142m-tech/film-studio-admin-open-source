@extends('layouts.admin')
@section('title', 'นำเข้าซีรีส์จาก API')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="text-primary small fw-semibold text-uppercase" style="letter-spacing:.1em">CONTENT IMPORT WORKFLOW</div>
        <h1 class="h4 mb-1 mt-2">นำเข้าซีรีส์จาก SeriesJeen API</h1>
        <p class="text-secondary mb-0">กรอก API key แล้วระบบจะดึงรายการและบันทึกเป็นฉบับร่างให้อัตโนมัติ</p>
    </div>
    <a href="{{ route_path('movies.index') }}" class="btn btn-outline-secondary"><i class="bi bi-collection-play me-1"></i> ดูคลังหนัง</a>
</div>

<div id="import-alert" class="alert d-none" role="alert"></div>
<div class="alert alert-info border-0 shadow-sm">
    <div class="d-flex gap-2"><i class="bi bi-shield-lock fs-5"></i><div><strong>คีย์จะไม่ถูกบันทึก</strong><div class="small mt-1">ระบบใช้คีย์ในคำขอดึงข้อมูลครั้งนี้เท่านั้น และจะไม่เก็บไว้ในฐานข้อมูลหรือ local storage</div></div></div>
</div>

<div class="card shadow-sm mb-4 import-card">
    <div class="card-header bg-white d-flex align-items-center gap-2 py-3"><span class="badge rounded-pill text-bg-primary">01</span><strong>เชื่อมต่อแหล่งข้อมูล</strong><span class="text-secondary small ms-auto">ลอง endpoint มาตรฐานให้อัตโนมัติ</span></div>
    <div class="card-body">
        <form id="api-import-form" action="{{ route_path('integration.preview') }}" method="post">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-lg-5"><label class="form-label" for="api-source">แหล่งข้อมูล</label><select id="api-source" name="source" class="form-select"><option value="v2">SeriesJeen API v2 · https://api-v2.seriesjeen.online</option><option value="legacy">SeriesJeen API · https://api.seriesjeen.online</option></select></div>
                <div class="col-lg-5"><label class="form-label" for="api-key">API key <span class="text-danger">*</span></label><div class="input-group"><span class="input-group-text"><i class="bi bi-key"></i></span><input id="api-key" name="api_key" type="password" class="form-control" autocomplete="off" placeholder="วางคีย์ของคุณที่นี่" required></div></div>
                <div class="col-lg-2 d-grid"><button id="fetch-button" class="btn btn-primary" type="submit"><i class="bi bi-cloud-arrow-down me-1"></i> ดึงรายการ</button></div>
            </div>
            <div class="form-text mt-3"><i class="bi bi-info-circle me-1"></i>ระบบจะลอง `/`, `/api`, `/series`, `/shows`, `/movies`, `/latest` และส่งทั้ง `X-API-Key` กับ Bearer token</div>
        </form>
    </div>
</div>

<section id="import-results" class="d-none">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3"><div><span class="badge rounded-pill text-bg-light border text-primary">02 · SELECT</span><h2 class="h5 mb-0 mt-2">รายการจาก API <span id="result-count" class="text-secondary fw-normal"></span></h2></div><button type="button" class="btn btn-outline-secondary btn-sm" id="select-all"><i class="bi bi-check2-square me-1"></i> เลือกทั้งหมด</button></div>
    <div class="row g-3 align-items-start">
        <div class="col-xl-7"><div class="card shadow-sm"><div class="card-header bg-white d-flex align-items-center gap-2"><div class="input-group input-group-sm" style="max-width:320px"><span class="input-group-text"><i class="bi bi-search"></i></span><input id="result-search" type="search" class="form-control" placeholder="ค้นหาชื่อเรื่อง..."></div><span class="text-secondary small ms-auto" id="selection-count"></span></div><div id="result-list" class="list-group list-group-flush"></div></div></div>
        <div class="col-xl-5"><div class="card shadow-sm preview-card"><div class="card-header bg-white d-flex align-items-center justify-content-between"><span class="fw-semibold"><i class="bi bi-play-circle me-1 text-primary"></i> พรีวิวรายการ</span><span class="badge text-bg-light" id="preview-source">API</span></div><div class="card-body" id="preview-panel"><div class="text-center text-secondary py-5"><i class="bi bi-film fs-1 d-block mb-2"></i>เลือกเรื่องเพื่อดูรายละเอียดและเครื่องเล่น</div></div></div></div>
    </div>
    <div class="card shadow-sm mt-3"><div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3"><span class="text-secondary small"><i class="bi bi-check-circle text-success me-1"></i>ระบบจะบันทึกรายการทั้งหมดเป็นฉบับร่างทันทีหลังดึงข้อมูล</span><button type="button" class="btn btn-primary d-none" id="import-button"><i class="bi bi-database-add me-1"></i> นำเข้ารายการที่เลือก</button></div></div>
</section>

<style>
.import-card { border-top: 3px solid var(--bs-primary); }
.import-item { cursor:pointer; transition:background .15s ease,border-color .15s ease; }
.import-item:hover,.import-item.active { background:#f5f9ff; }
.import-item.active { box-shadow:inset 3px 0 0 var(--bs-primary); }
.import-item .poster { width:52px; height:68px; border-radius:.45rem; object-fit:cover; background:#eef2f7; }
.import-item .form-check-input { margin-top:.25rem; }
.preview-card { position:sticky; top:1rem; }
.preview-player { width:100%; aspect-ratio:16/9; background:#101828; border-radius:.5rem; object-fit:cover; }
.preview-placeholder { aspect-ratio:16/9; background:#101828; color:#98a2b3; border-radius:.5rem; display:flex; flex-direction:column; align-items:center; justify-content:center; }
.episode-button { border:1px solid #e6eaf0; background:#fff; border-radius:.4rem; padding:.45rem .6rem; font-size:.8rem; text-align:left; }
.episode-button:hover,.episode-button.active { border-color:#86b7fe; background:#eff6ff; color:#0d6efd; }
</style>
<script>
(() => {
    const form = document.getElementById('api-import-form');
    const results = document.getElementById('import-results');
    const list = document.getElementById('result-list');
    const preview = document.getElementById('preview-panel');
    const alertBox = document.getElementById('import-alert');
    const sourceSelect = document.getElementById('api-source');
    const search = document.getElementById('result-search');
    const state = { items: [], selected: new Set(), active: null };
    const importUrl = @json(route_path('integration.import'));
    const moviesUrl = @json(route_path('movies.index'));

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
    const poster = (item) => item.poster_path || 'https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?auto=format&fit=crop&w=320&q=80';
    const showAlert = (type, message) => { alertBox.className = `alert alert-${type}`; alertBox.innerHTML = message; alertBox.classList.remove('d-none'); window.scrollTo({top:0,behavior:'smooth'}); };
    const hideAlert = () => alertBox.classList.add('d-none');
    const selectedItems = () => state.items.filter((item) => state.selected.has(String(item.external_id)));

    const updateSelection = () => {
        const count = selectedItems().length;
        document.getElementById('selection-count').textContent = `${count}/${state.items.length} เลือกแล้ว`;
        const footerSelection = document.getElementById('footer-selection');
        if (footerSelection) footerSelection.textContent = count;
        document.getElementById('select-all').innerHTML = count === state.items.length && count > 0 ? '<i class="bi bi-x-square me-1"></i> ยกเลิกทั้งหมด' : '<i class="bi bi-check2-square me-1"></i> เลือกทั้งหมด';
    };

    const renderPreview = (item) => {
        state.active = item;
        const episodes = Array.isArray(item.episodes) ? item.episodes : [];
        const playable = item.playback_url || episodes[0]?.video_url;
        preview.innerHTML = `<div class="mb-3">${playable ? `<video class="preview-player" controls poster="${escapeHtml(poster(item))}" src="${escapeHtml(playable)}"></video>` : '<div class="preview-placeholder"><i class="bi bi-camera-video fs-2 mb-2"></i><span>ยังไม่มีลิงก์วิดีโอ</span></div>'}</div><div class="d-flex gap-3"><img class="poster rounded" style="width:64px;height:84px;object-fit:cover" src="${escapeHtml(poster(item))}" alt=""><div><h3 class="h6 mb-1">${escapeHtml(item.title)}</h3><div class="text-secondary small mb-2">${escapeHtml(item.original_title || '')}</div><div class="d-flex flex-wrap gap-1">${(item.genres || []).map((genre) => `<span class="badge text-bg-light">${escapeHtml(genre)}</span>`).join('')}<span class="badge text-bg-light">${episodes.length} ตอน</span></div></div></div><p class="text-secondary small mt-3 mb-2">${escapeHtml(item.overview || 'ยังไม่มีเรื่องย่อจากแหล่งข้อมูล')}</p>${episodes.length ? `<div class="border-top pt-2"><div class="small fw-semibold mb-2">เลือกตอนเพื่อทดลองเล่น</div><div class="d-grid gap-1">${episodes.map((episode, index) => `<button type="button" class="episode-button" data-episode-index="${index}"><i class="bi bi-play-circle me-1"></i> ตอนที่ ${escapeHtml(episode.number)} · ${escapeHtml(episode.title)}</button>`).join('')}</div></div>` : ''}`;
        preview.querySelectorAll('[data-episode-index]').forEach((button) => button.addEventListener('click', () => { const episode = episodes[Number(button.dataset.episodeIndex)]; if (episode?.video_url) { const video = preview.querySelector('video'); if (video) { video.src = episode.video_url; video.load(); video.play().catch(() => {}); } } }));
    };

    const renderList = () => {
        const query = search.value.trim().toLocaleLowerCase();
        const visible = state.items.filter((item) => `${item.title} ${item.original_title || ''}`.toLocaleLowerCase().includes(query));
        list.innerHTML = visible.length ? visible.map((item) => { const id = String(item.external_id); return `<button type="button" class="list-group-item list-group-item-action import-item d-flex align-items-center gap-3 ${state.active?.external_id === item.external_id ? 'active' : ''}" data-item-id="${escapeHtml(id)}"><input class="form-check-input flex-shrink-0" type="checkbox" ${state.selected.has(id) ? 'checked' : ''} aria-label="เลือก ${escapeHtml(item.title)}"><img class="poster" src="${escapeHtml(poster(item))}" alt=""><span class="min-w-0 text-start"><strong class="d-block text-truncate">${escapeHtml(item.title)}</strong><span class="small text-secondary d-block text-truncate">${escapeHtml(item.original_title || item.overview || '')}</span><span class="small text-secondary">${(item.episodes || []).length} ตอน · ${(item.genres || []).slice(0,2).map(escapeHtml).join(' · ') || 'ไม่ระบุหมวด'}</span></span></button>`; }).join('') : '<div class="text-center text-secondary py-5">ไม่พบรายการที่ตรงกับคำค้น</div>';
        list.querySelectorAll('[data-item-id]').forEach((button) => button.addEventListener('click', (event) => { const id = button.dataset.itemId; if (event.target.matches('input')) state.selected.has(id) ? state.selected.delete(id) : state.selected.add(id); else renderPreview(state.items.find((item) => String(item.external_id) === id)); renderList(); updateSelection(); }));
        updateSelection();
    };

    const saveItems = async (items) => {
        const response = await fetch(importUrl, { method:'POST', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.querySelector('[name="_token"]').value}, body:JSON.stringify({source:sourceSelect.value,items}) });
        const payload = await response.json();
        if (!response.ok || !payload.ok) throw new Error(payload.message || 'บันทึกรายการไม่สำเร็จ');
        return payload;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault(); hideAlert(); const button = document.getElementById('fetch-button'); button.disabled = true; button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> กำลังดึงและบันทึก...';
        try {
            const response = await fetch(form.action, { method:'POST', headers:{'Accept':'application/json','X-CSRF-TOKEN':form.querySelector('[name="_token"]').value}, body:new FormData(form) });
            const payload = await response.json(); if (!response.ok || !payload.ok) throw new Error(payload.message || (payload.details || []).join(', ') || 'ไม่สามารถดึงข้อมูลได้');
            state.items = payload.items || []; state.selected = new Set(state.items.map((item) => String(item.external_id))); state.active = state.items[0] || null; document.getElementById('result-count').textContent = `(${state.items.length} รายการ)`; document.getElementById('preview-source').textContent = payload.endpoint || sourceSelect.value; results.classList.remove('d-none'); renderList(); if (state.active) renderPreview(state.active);
            const saved = await saveItems(state.items); showAlert('success', `<i class="bi bi-check-circle me-1"></i> ดึงข้อมูลและบันทึกลงฐานข้อมูลแล้ว ${saved.count} รายการ`); window.setTimeout(() => { window.location.href = moviesUrl; }, 700);
        } catch (error) { showAlert('danger', `<i class="bi bi-exclamation-triangle me-1"></i> ${escapeHtml(error.message)}`); } finally { button.disabled = false; button.innerHTML = '<i class="bi bi-cloud-arrow-down me-1"></i> ดึงรายการ'; }
    });

    document.getElementById('select-all').addEventListener('click', () => { if (state.selected.size === state.items.length) state.selected.clear(); else state.items.forEach((item) => state.selected.add(String(item.external_id))); renderList(); });
    search.addEventListener('input', renderList);
    document.getElementById('import-button').addEventListener('click', async () => { const items = selectedItems(); if (!items.length) return showAlert('warning', 'กรุณาเลือกรายการที่ต้องการนำเข้าอย่างน้อย 1 รายการ'); const button = document.getElementById('import-button'); button.disabled = true; button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> กำลังบันทึก...'; try { const response = await fetch(importUrl, { method:'POST', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.querySelector('[name="_token"]').value}, body:JSON.stringify({source:sourceSelect.value,items}) }); const payload = await response.json(); if (!response.ok || !payload.ok) throw new Error(payload.message || 'นำเข้าไม่สำเร็จ'); window.location.href = moviesUrl; } catch (error) { showAlert('danger', `<i class="bi bi-exclamation-triangle me-1"></i> ${escapeHtml(error.message)}`); button.disabled = false; button.innerHTML = '<i class="bi bi-database-add me-1"></i> นำเข้ารายการที่เลือก'; } });
})();
</script>
@endsection

@extends('layouts.app')
@section('title', 'Central de Ajuda | Vitallis')
@section('header', 'Central de Ajuda')
@section('subtitle', 'Aprenda a utilizar o Vitallis')
@section('content')
<div id="vit-help">
    <h1>Central de Ajuda</h1>
    <form method="GET" action="{{ route('help-center.index') }}" class="vh-filters" role="search">
        <div class="vh-search">
            <label for="vh-search" class="vh-sr">Pesquisar videoaulas</label>
            <input id="vh-search" name="search" maxlength="150" value="{{ $search }}" placeholder="O que você deseja aprender?">
        </div>
        <div>
            <label for="vh-category" class="vh-sr">Categoria</label>
            <select id="vh-category" name="category">
                <option value="">Todas as categorias</option>
                @foreach($categories as $option)
                    <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="vh-secondary">Pesquisar</button>
        @if($search !== '' || $category !== '')
            <a href="{{ route('help-center.index') }}" class="vh-clear">Limpar</a>
        @endif
    </form>

    @if($lessons->isEmpty())
        <section class="vh-empty">
            <div class="vh-empty-icon" aria-hidden="true">
                <span class="vh-play"></span>
            </div>
            <h2>{{ $hasLessons ? 'Nenhuma aula encontrada' : 'Nenhuma videoaula disponível' }}</h2>
            <p>{{ $hasLessons ? 'Tente pesquisar por outro termo ou categoria.' : 'As videoaulas aparecerão aqui conforme forem disponibilizadas para as suas permissões de acesso.' }}</p>
        </section>
    @else
        <section class="vh-list" aria-label="Videoaulas disponíveis">
            @foreach($lessons as $lesson)
                <div class="vh-lesson">
                    <div class="vh-thumb" aria-hidden="true"><span class="vh-play"></span></div>
                    <div class="vh-info">
                        <span class="vh-category">{{ $lesson['category'] }}</span>
                        <h2>{{ $lesson['title'] }}</h2>
                        @if($lesson['description'] !== '')<p title="{{ $lesson['description'] }}">{{ $lesson['description'] }}</p>@endif
                    </div>
                    <button class="vh-watch" type="button" data-help-video="{{ route('help-center.video', ['lesson'=>$lesson['id'],'version'=>$lesson['version']]) }}" data-help-title="{{ $lesson['title'] }}">Assistir aula</button>
                </div>
            @endforeach
            <nav class="vh-pages" aria-label="Paginação das videoaulas">
                <span>{{ $lessons->firstItem() }}–{{ $lessons->lastItem() }} de {{ $lessons->total() }}</span>
                <div>
                    @if($lessons->onFirstPage())<span aria-disabled="true">Anterior</span>@else<a href="{{ $lessons->previousPageUrl() }}">Anterior</a>@endif
                    <span aria-current="page">{{ $lessons->currentPage() }} / {{ $lessons->lastPage() }}</span>
                    @if($lessons->hasMorePages())<a href="{{ $lessons->nextPageUrl() }}">Próxima</a>@else<span aria-disabled="true">Próxima</span>@endif
                </div>
            </nav>
        </section>
    @endif

    <dialog id="vh-dialog" aria-labelledby="vh-video-title">
        <div class="vh-modal">
            <div class="vh-modal-header">
                <h2 id="vh-video-title"></h2>
                <button type="button" id="vh-close" class="vh-secondary">Fechar</button>
            </div>
            <video id="vh-video" controls playsinline preload="none" controlslist="nodownload" aria-label="Videoaula"></video>
            <p id="vh-error" role="alert" hidden>Não foi possível carregar esta aula. Verifique se ela continua disponível no seu contexto de acesso.</p>
            <div class="vh-modal-footer">
                <label for="vh-speed">Velocidade</label>
                <select id="vh-speed">
                    <option value="0.75">0,75×</option><option value="1" selected>Normal (1×)</option>
                    <option value="1.25">1,25×</option><option value="1.5">1,5×</option><option value="2">2×</option>
                </select>
                <button class="vh-secondary" id="vh-fullscreen" type="button">Tela cheia</button>
            </div>
        </div>
    </dialog>
</div>
<style>
#vit-help{font:inherit;color:#0f172a;min-width:0;display:grid;gap:12px}
#vit-help h1{font-size:24px;font-weight:600;line-height:1.3;margin:0 0 2px}
#vit-help .vh-sr{position:absolute;width:1px;height:1px;padding:0;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
#vit-help .vh-filters,#vit-help .vh-empty,#vit-help .vh-list{background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 1px 3px #0f172a0d}
#vit-help .vh-filters{padding:10px 12px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
#vit-help .vh-search{flex:1;min-width:160px}
#vit-help :is(input,select){box-sizing:border-box;background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:9px 12px;height:40px;color:#334155;font-size:14px}
#vit-help input{width:100%} #vh-category{max-width:220px}
#vit-help :is(button,a,select,input):focus-visible{outline:2px solid #059669;outline-offset:2px}
#vit-help :is(.vh-secondary,.vh-watch){border-radius:8px;padding:9px 14px;font-size:14px;font-weight:600;white-space:nowrap;cursor:pointer;border:1px solid #cbd5e1;background:#fff;color:#334155}
#vit-help .vh-watch{background:#047857;border-color:#047857;color:#fff}
#vit-help .vh-watch:hover{background:#065f46}
#vit-help .vh-clear{font-size:14px;color:#047857;font-weight:500}
#vit-help .vh-empty{display:grid;justify-items:center;text-align:center;gap:8px;padding:46px 24px;color:#475569}
#vit-help .vh-empty h2{font-size:17px;font-weight:600;color:#0f172a}
#vit-help .vh-empty p{font-size:14px;max-width:520px}
#vit-help .vh-empty-icon,#vit-help .vh-thumb{display:grid;place-items:center;background:#ecfdf5;color:#047857;border-radius:10px}
#vit-help .vh-empty-icon{width:60px;height:48px;margin-bottom:4px}
#vit-help .vh-play{width:0;height:0;border-top:8px solid transparent;border-bottom:8px solid transparent;border-left:12px solid currentColor;margin-left:3px}
#vit-help .vh-lesson{display:flex;align-items:center;gap:14px;min-height:78px;padding:9px 16px;border-bottom:1px solid #e2e8f0}
#vit-help .vh-thumb{width:64px;height:44px;flex:none}
#vit-help .vh-info{flex:1;min-width:0}
#vit-help .vh-info h2{font-size:15px;font-weight:600;line-height:1.3;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#vit-help .vh-info p{font-size:13px;color:#64748b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#vit-help .vh-category{font-size:11px;font-weight:600;color:#047857;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#vit-help .vh-pages{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 16px;font-size:13px;color:#475569}
#vit-help .vh-pages>div{display:flex;align-items:center;gap:10px}
#vit-help .vh-pages a,#vit-help .vh-pages [aria-disabled]{border:1px solid #e2e8f0;border-radius:7px;padding:6px 10px;color:#047857}
#vit-help .vh-pages [aria-disabled]{color:#94a3b8}
#vh-dialog{position:fixed;inset:0;margin:auto;width:min(80vw,1100px);max-width:calc(100vw - 24px);max-height:calc(100dvh - 32px);padding:0;border:1px solid #cbd5e1;border-radius:14px;background:white;box-shadow:0 20px 60px #0f172a55;color:#0f172a;overflow:auto}
#vh-dialog::backdrop{background:#0f172a99}
#vh-dialog .vh-modal{display:flex;flex-direction:column;gap:12px;padding:14px 18px}
#vh-dialog .vh-modal-header,#vh-dialog .vh-modal-footer{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
#vh-dialog .vh-modal-header h2{flex:1;font-size:17px;font-weight:600;min-width:0;overflow-wrap:anywhere}
#vh-video{display:block;width:100%;height:auto;aspect-ratio:16/9;max-height:calc(100dvh - 190px);object-fit:contain;background:#111827;border-radius:8px}
#vh-video:fullscreen{width:100%;height:100%;max-height:none;aspect-ratio:auto;border-radius:0}
#vh-dialog .vh-modal-footer label{font-size:13px;color:#475569}
#vh-fullscreen{margin-left:auto}
#vh-error{color:#b91c1c;font-size:14px}
@media(min-width:901px) and (max-height:900px){main:has(#vit-help)>.p-6{padding-block:16px}#vit-help .vh-lesson{min-height:68px;padding-block:6px}#vit-help{gap:10px}}
@media(max-width:680px){#vh-dialog{width:calc(100vw - 24px)}#vit-help .vh-thumb{display:none}#vit-help .vh-lesson{padding-inline:10px;gap:8px}#vit-help .vh-filters>div{min-width:0}#vit-help .vh-search{flex-basis:100%}#vit-help .vh-pages{flex-wrap:wrap}}
</style>
<script>
(() => {
    const root=document.getElementById('vit-help'), dialog=document.getElementById('vh-dialog');
    const video=document.getElementById('vh-video'), title=document.getElementById('vh-video-title');
    const speed=document.getElementById('vh-speed'), error=document.getElementById('vh-error');
    let trigger=null;
    root.addEventListener('click', event => {
        const button=event.target.closest('[data-help-video]');
        if(!button)return;
        trigger=button; title.textContent=button.dataset.helpTitle; error.hidden=true;
        speed.value='1';video.playbackRate=1; video.src=button.dataset.helpVideo;
        dialog.showModal();video.load();video.play().catch(()=>{});
    });
    document.getElementById('vh-close').addEventListener('click',()=>dialog.close());
    dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close()});
    dialog.addEventListener('close',()=>{
        video.pause();video.removeAttribute('src');video.load();error.hidden=true;trigger?.focus();trigger=null;
    });
    speed.addEventListener('change',()=>{video.playbackRate=Number(speed.value)});
    video.addEventListener('error',()=>{if(dialog.open&&video.hasAttribute('src'))error.hidden=false});
    document.getElementById('vh-fullscreen').addEventListener('click',()=>{
        if(video.requestFullscreen)video.requestFullscreen().catch(()=>{});
        else if(video.webkitEnterFullscreen)video.webkitEnterFullscreen();
    });
})();
</script>
@endsection

<?php

namespace App\Http\Controllers;

use App\Services\HelpCenter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class HelpCenterController extends Controller
{
    public function index(Request $request, HelpCenter $help): View
    {
        $visible = $help->visible($request->user());
        $categories = $visible->pluck('category')->unique()->sort()->values();
        $search = $request->query('search', '');
        $category = $request->query('category', '');
        $search = is_string($search) ? mb_substr(trim($search), 0, 150) : '';
        $category = is_string($category) && $categories->containsStrict($category) ? $category : '';
        $filtered = $visible->filter(function (array $lesson) use ($search, $category) {
            return ($category === '' || $lesson['category'] === $category)
                && ($search === '' || mb_stripos($lesson['title'].' '.$lesson['description'].' '.$lesson['category'], $search) !== false);
        })->values();
        // Nunca expor caminho físico nem permissões do catálogo na interface.
        $rows = $filtered->map(fn ($l) => array_intersect_key($l, array_flip(['id','version','title','description','category'])));
        $perPage = 5;
        $page = min(max(1, LengthAwarePaginator::resolveCurrentPage()), max(1, (int)ceil($rows->count() / $perPage)));
        $lessons = new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
            'path' => route('help-center.index'),
            'query' => array_filter(['search'=>$search, 'category'=>$category], fn ($v) => $v !== ''),
        ]);

        return view('help-center', [
            'lessons'=>$lessons, 'categories'=>$categories, 'search'=>$search,
            'category'=>$category, 'hasLessons'=>$visible->isNotEmpty(),
        ]);
    }

    public function video(Request $request, HelpCenter $help, string $lesson): Response
    {
        $entry = $help->visible($request->user())->firstWhere('id', $lesson);
        $version = $request->query('version');
        abort_unless($entry && is_string($version) && $version === (string)$entry['version'] && $help->complete($entry), 404);
        $size = $entry['size'];
        $start = 0;
        $end = $size-1;
        $status = 200;
        $headers = [
            'Content-Type'=>$entry['mime'], 'Content-Disposition'=>'inline',
            'Accept-Ranges'=>'bytes','X-Content-Type-Options'=>'nosniff',
            'Cache-Control'=>'private, no-store',
        ];
        $range = $request->header('Range');
        if ($range !== null) {
            // Um intervalo por requisição, suficiente para busca dos players HTML5.
            $valid = preg_match('/^bytes=(\d{0,10})-(\d{0,10})$/D', trim($range), $m)
                && ($m[1] !== '' || $m[2] !== '');
            if ($valid && $m[1] === '') {
                $suffix = (int)$m[2];
                $valid = $suffix>0;
                $start = max(0,$size-$suffix);
            } elseif ($valid) {
                $start = (int)$m[1];
                $end = $m[2] === '' ? $size-1 : min((int)$m[2],$size-1);
                $valid = $start<$size && $start<=$end;
            }
            if (!$valid) return response('',416,$headers+['Content-Range'=>'bytes */'.$size]);
            $status=206;
            $headers['Content-Range']="bytes $start-$end/$size";
        }
        $headers['Content-Length']=(string)($end-$start+1);
        if ($request->isMethod('HEAD')) return response('', $status, $headers);
        return response()->stream(fn()=> $help->stream($entry,$start,$end),$status,$headers);
    }
}

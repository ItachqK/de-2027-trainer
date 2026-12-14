<?php

namespace App\Http\Controllers;

use App\Models\UserState;
use Illuminate\Http\Request;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

class HandbookController extends Controller
{
    public function index(Request $request)
    {
        $chapters = config('handbook.chapters', []);
        $done = $this->done($request->user());

        $items = [];
        $next = null;

        foreach ($chapters as $n => $chapter) {
            $isDone = isset($done[$chapter['slug']]);

            $items[] = $chapter + [
                'num' => $n + 1,
                'done' => $isDone,
            ];

            if (! $isDone && $next === null) {
                $next = $chapter;
            }
        }

        $total = count($items);
        $count = count(array_filter(array_column($items, 'done')));

        return view('handbook.index', [
            'items' => $items,
            'next' => $next ?? ($items[0] ?? null),
            'total' => $total,
            'done' => $count,
            'percent' => $total > 0 ? (int) round($count / $total * 100) : 0,
            'minutes' => array_sum(array_column($chapters, 'minutes')),
            'intro' => config('handbook.intro'),
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $chapters = config('handbook.chapters', []);
        $index = array_search($slug, array_column($chapters, 'slug'), true);

        abort_if($index === false, 404);

        $chapter = $chapters[$index];
        $path = resource_path('handbook/'.$chapter['file']);

        abort_unless(is_file($path), 404);

        $done = $this->done($request->user());

        return view('handbook.show', [
            'chapter' => $chapter + ['num' => $index + 1, 'done' => isset($done[$slug])],
            'html' => $this->markdown((string) file_get_contents($path)),
            'prev' => $chapters[$index - 1] ?? null,
            'next' => $chapters[$index + 1] ?? null,
            'total' => count($chapters),
            'doneCount' => count($done),
        ]);
    }

    public function toggle(Request $request, string $slug)
    {
        $exists = in_array($slug, array_column(config('handbook.chapters', []), 'slug'), true);

        abort_unless($exists, 404);

        $user = $request->user();
        $state = UserState::where('user_id', $user->id)->value('data');
        $state = is_array($state) ? $state : [];

        $handbook = $state['handbook'] ?? [];

        if (isset($handbook[$slug])) {
            unset($handbook[$slug]);
            $checked = false;
        } else {
            $handbook[$slug] = true;
            $checked = true;
        }

        $state['handbook'] = $handbook;

        UserState::updateOrCreate(['user_id' => $user->id], ['data' => $state]);

        $total = count(config('handbook.chapters', []));
        $done = count($handbook);

        return response()->json([
            'checked' => $checked,
            'done' => $done,
            'total' => $total,
            'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
        ]);
    }

    /** Отметки глав: user_states.data.handbook. */
    private function done($user): array
    {
        $state = UserState::where('user_id', $user->id)->value('data');

        return is_array($state) ? (array) ($state['handbook'] ?? []) : [];
    }

    private function markdown(string $text): string
    {
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);
        $environment->addExtension(new AutolinkExtension);

        return (string) (new MarkdownConverter($environment))->convert($text);
    }
}

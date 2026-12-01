<?php

namespace App\Modules\Editorial;

use App\Models\User;
use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EditorialTaskController
{
    public function index(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $context = $this->context($request);

        return Inertia::render('Editorial/Tasks', $context + [
            'tasks' => $this->tasks($request)->orderBy('completed')->orderByDesc('editorial_tasks.id')
                ->leftJoin('users', 'users.id', '=', 'editorial_tasks.assignee_id')
                ->paginate(20, ['editorial_tasks.id', 'title', 'description', 'completed', 'due_at', 'assignee_id', 'users.name as assignee'])
                ->through(function ($task) {
                    $task->completed = (bool) $task->completed;
                    $task->due_at = $task->due_at === null ? null : Carbon::parse($task->due_at)->timezone(Article::EDITORIAL_TIMEZONE)->format('Y-m-d\TH:i');

                    return $task;
                }),
            'members' => $context['canManage'] ? User::whereIn('id', User::tenantPermissionQuery($tenant, 'portal.access')->select('memberships.user_id'))
                ->orderBy('name')->get(['id', 'name']) : [],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $context = $this->context($request);
        abort_unless($context['canManage'], 403);
        $tenant = $request->attributes->get(Tenant::class);
        $data = $this->taskValues($request, $tenant);

        DB::table('editorial_tasks')->insert($data + ['tenant_id' => $tenant->id, 'created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('editorial.tasks')->with('status', 'Pauta registrada.');
    }

    public function update(Request $request, int $task): RedirectResponse
    {
        $tenant = $request->attributes->get(Tenant::class);
        $input = $request->validate(['completed' => ['required', 'boolean']]);
        $manager = $this->context($request)['canManage'];

        DB::transaction(function () use ($request, $tenant, $task, $input, $manager): void {
            $query = $this->tasks($request)->where('editorial_tasks.id', $task);
            abort_if((clone $query)->lockForUpdate()->first() === null, 404);

            $values = $manager && $request->has('title') ? $this->taskValues($request, $tenant) : [];
            $query->update($values + ['completed' => $input['completed'], 'updated_at' => now()]);
        });

        return back()->with('status', 'Pauta atualizada.');
    }

    public function calendar(Request $request): Response
    {
        $input = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $input['month'] ?? now(Article::EDITORIAL_TIMEZONE)->format('Y-m');
        $start = Carbon::createFromFormat('!Y-m', $month, Article::EDITORIAL_TIMEZONE);
        $next = $start->copy()->addMonth();
        $firstUtc = $start->copy()->utc();
        $nextUtc = $next->copy()->utc();
        $tenant = $request->attributes->get(Tenant::class);
        $context = $this->context($request);

        $articles = DB::table('articles')->where('tenant_id', $tenant->id)->whereIn('status', ['draft', 'scheduled'])
            ->when(! $context['canManage'], fn (Builder $query) => $query->where('created_by', $request->user()->id))
            ->where(function (Builder $query) use ($firstUtc, $nextUtc): void {
                $query->where(fn (Builder $draft) => $draft->where('status', 'draft')->where('planned_at', '>=', $firstUtc)->where('planned_at', '<', $nextUtc))
                    ->orWhere(fn (Builder $scheduled) => $scheduled->where('status', 'scheduled')->where('publish_at', '>=', $firstUtc)->where('publish_at', '<', $nextUtc));
            })
            ->selectRaw("id, title, COALESCE(publish_at, planned_at) as event_at, CASE WHEN status = 'scheduled' THEN 'publicacao' ELSE 'artigo' END as kind");
        $tasks = $this->tasks($request)->where('due_at', '>=', $firstUtc)->where('due_at', '<', $nextUtc)
            ->selectRaw("id, title, due_at as event_at, 'pauta' as kind");
        $events = DB::query()->fromSub($articles->unionAll($tasks), 'events')->orderBy('event_at')->orderBy('kind')->orderBy('id')
            ->paginate(50)->withQueryString()->through(function ($event) {
                $event->event_at = Carbon::parse($event->event_at)->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i');

                return $event;
            });

        return Inertia::render('Editorial/Calendar', $context + [
            'events' => $events->items(),
            'previousPage' => $events->previousPageUrl(),
            'nextPage' => $events->nextPageUrl(),
            'month' => $month,
            'previousMonth' => $start->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $next->format('Y-m'),
        ]);
    }

    private function tasks(Request $request): Builder
    {
        $ctx = $this->context($request);

        return DB::table('editorial_tasks')->where('editorial_tasks.tenant_id', $request->attributes->get(Tenant::class)->id)
            ->when(! $ctx['canManage'], fn (Builder $query) => $query->where('assignee_id', $request->user()->id));
    }

    private function context(Request $request): array
    {
        $tenant = $request->attributes->get(Tenant::class);

        return ['portal' => $tenant->name, 'canManage' => $request->user()->hasTenantPermission($tenant, 'portal.manage')];
    }

    private function taskValues(Request $request, Tenant $tenant): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:4000'],
            'assignee_id' => ['nullable', 'integer', 'min:1'],
            'due_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ], ['title.required' => 'Informe o título da pauta.', 'due_at.date_format' => 'Informe uma data e hora válidas.']);

        $assignee = $data['assignee_id'] ?? null;
        if ($assignee !== null && ! User::tenantPermissionQuery($tenant, 'portal.access')->where('memberships.user_id', $assignee)->exists()) {
            throw ValidationException::withMessages(['assignee_id' => 'Escolha uma conta vinculada a este portal.']);
        }

        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'assignee_id' => $assignee,
            'due_at' => isset($data['due_at']) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['due_at'], Article::EDITORIAL_TIMEZONE)->utc() : null,
        ];
    }
}

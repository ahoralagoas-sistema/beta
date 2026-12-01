<?php

namespace App\Modules\Editorial;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class EditorialNotificationController
{
    public function index(Request $request): Response
    {
        $tenant = $request->attributes->get(Tenant::class);
        $manager = $request->user()->hasTenantPermission($tenant, 'portal.manage');
        $data = $this->recipient($request)
            ->join('articles', 'articles.id', '=', 'editorial_notifications.article_id')
            ->orderByDesc('editorial_notifications.id')
            ->paginate(25, ['editorial_notifications.*', 'articles.title', 'articles.created_by'])
            ->through(fn ($item) => [
                'id' => $item->id,
                'articleId' => $manager || $item->created_by === $request->user()->id ? $item->article_id : null,
                'title' => $manager || $item->created_by === $request->user()->id ? $item->title : null,
                'event' => ArticleWorkflow::EVENTS[$item->event],
                'read' => $item->read_at !== null,
                'date' => Carbon::parse($item->created_at)->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Editorial/Notifications', [
            'portal' => $tenant->name, 'canManage' => $manager, 'notifications' => $data,
        ]);
    }

    public function read(Request $request, int $notification): RedirectResponse
    {
        $query = $this->recipient($request)->where('editorial_notifications.id', $notification);
        abort_unless($query->exists(), 404);
        $query->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    private function recipient(Request $request): Builder
    {
        return DB::table('editorial_notifications')->where([
            'editorial_notifications.tenant_id' => $request->attributes->get(Tenant::class)->id,
            'editorial_notifications.user_id' => $request->user()->id,
        ]);
    }
}

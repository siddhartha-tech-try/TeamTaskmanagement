<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\TaskStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditTrailController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $filters = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(TaskStatus::values())],
            'changed_by' => ['sometimes', 'integer', Rule::exists('users', 'id')],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
            'search' => ['sometimes', 'string', 'max:255'],
        ]);

        $auditTrails = TaskStatusHistory::query()
            ->with(['task:id,title,deleted_at', 'changedBy:id,name,email'])
            ->latest('changed_at')
            ->latest('id')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('new_status', $status))
            ->when($filters['changed_by'] ?? null, fn (Builder $query, int $userId) => $query->where('changed_by', $userId))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('changed_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('changed_at', '<=', $date))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('task', function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%");
                });
            })
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('audit-trails/index', [
            'auditTrails' => [
                'data' => $auditTrails->getCollection()
                    ->map(fn (TaskStatusHistory $history): array => $this->auditTrailRow($history))
                    ->values(),
                'meta' => [
                    'current_page' => $auditTrails->currentPage(),
                    'from' => $auditTrails->firstItem(),
                    'last_page' => $auditTrails->lastPage(),
                    'to' => $auditTrails->lastItem(),
                    'total' => $auditTrails->total(),
                ],
                'links' => [
                    'prev' => $auditTrails->previousPageUrl(),
                    'next' => $auditTrails->nextPageUrl(),
                ],
            ],
            'filters' => [
                'status' => $filters['status'] ?? null,
                'changed_by' => $filters['changed_by'] ?? null,
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'statusOptions' => TaskStatus::values(),
            'actorOptions' => User::query()
                ->whereHas('taskStatusHistories')
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ])
                ->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function auditTrailRow(TaskStatusHistory $history): array
    {
        return [
            'id' => $history->id,
            'task' => [
                'id' => $history->task?->id,
                'title' => $history->task?->title,
                'deleted' => $history->task?->trashed() ?? false,
            ],
            'old_status' => $history->old_status?->value,
            'new_status' => $history->new_status->value,
            'changed_at' => $history->changed_at?->toISOString(),
            'changed_by' => [
                'id' => $history->changedBy?->id,
                'name' => $history->changedBy?->name,
                'email' => $history->changedBy?->email,
            ],
        ];
    }
}

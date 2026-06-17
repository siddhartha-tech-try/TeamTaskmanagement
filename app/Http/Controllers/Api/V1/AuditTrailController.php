<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskStatusHistoryResource;
use App\Models\TaskStatusHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class AuditTrailController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(TaskStatus::values())],
            'changed_by' => ['sometimes', 'integer', Rule::exists('users', 'id')],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $auditTrails = TaskStatusHistory::query()
            ->with(['task:id,title,deleted_at', 'changedBy.roles'])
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
            ->paginate((int) ($filters['per_page'] ?? 15));

        return TaskStatusHistoryResource::collection($auditTrails);
    }
}

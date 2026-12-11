<?php

namespace App\Repositories;

use App\DTOs\TaskData;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TaskRepository
{
    private const SEARCH_TRANSLITERATION = [
        'á' => 'a',
        'à' => 'a',
        'ä' => 'a',
        'â' => 'a',
        'ã' => 'a',
        'Á' => 'a',
        'À' => 'a',
        'Ä' => 'a',
        'Â' => 'a',
        'Ã' => 'a',
        'é' => 'e',
        'è' => 'e',
        'ë' => 'e',
        'ê' => 'e',
        'É' => 'e',
        'È' => 'e',
        'Ë' => 'e',
        'Ê' => 'e',
        'í' => 'i',
        'ì' => 'i',
        'ï' => 'i',
        'î' => 'i',
        'Í' => 'i',
        'Ì' => 'i',
        'Ï' => 'i',
        'Î' => 'i',
        'ó' => 'o',
        'ò' => 'o',
        'ö' => 'o',
        'ô' => 'o',
        'õ' => 'o',
        'Ó' => 'o',
        'Ò' => 'o',
        'Ö' => 'o',
        'Ô' => 'o',
        'Õ' => 'o',
        'ú' => 'u',
        'ù' => 'u',
        'ü' => 'u',
        'û' => 'u',
        'Ú' => 'u',
        'Ù' => 'u',
        'Ü' => 'u',
        'Û' => 'u',
        'ñ' => 'n',
        'Ñ' => 'n',
    ];

    /**
     * @param  array{status?: string, priority?: string, search?: string|null, sort_by?: string, sort_direction?: string}  $filters
     * @return Collection<int, Task>
     */
    public function allForUser(int $userId, array $filters): Collection
    {
        $query = $this->filteredQueryForUser($userId, $filters, true);

        $this->applyOrdering($query, $filters);

        return $query->get();
    }

    /**
     * @param  array{status?: string, priority?: string, search?: string|null, sort_by?: string, sort_direction?: string}  $filters
     * @return array{todas: int, pendientes: int, completadas: int}
     */
    public function statusCountsForUser(int $userId, array $filters): array
    {
        $counts = $this->filteredQueryForUser($userId, $filters)
            ->select('status')
            ->selectRaw('COUNT(*) AS task_count')
            ->groupBy('status')
            ->get()
            ->pluck('task_count', 'status');

        $pending = (int) ($counts['Pendiente'] ?? 0);
        $completed = (int) ($counts['Completada'] ?? 0);

        return [
            'todas' => (int) $counts->sum(),
            'pendientes' => $pending,
            'completadas' => $completed,
        ];
    }

    /**
     * @return array{total_count: int, pending_count: int, overdue_count: int, completed_count: int}
     */
    public function summaryForUser(int $userId): array
    {
        $groups = Task::query()
            ->where('user_id', $userId)
            ->select('status', 'priority')
            ->selectRaw('COUNT(*) AS task_count')
            ->groupBy('status', 'priority')
            ->get();

        $summary = [
            'total_count' => 0,
            'pending_count' => 0,
            'overdue_count' => 0,
            'completed_count' => 0,
        ];

        foreach ($groups as $group) {
            $count = (int) $group->task_count;
            $summary['total_count'] += $count;

            if ($group->status === 'Pendiente') {
                $summary['pending_count'] += $count;
            }

            if ($group->status === 'Completada') {
                $summary['completed_count'] += $count;
            }
        }

        $summary['overdue_count'] = Task::query()
            ->where('user_id', $userId)
            ->where('status', 'Pendiente')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today()->toDateString())
            ->count();

        return $summary;
    }

    public function create(TaskData $data): Task
    {
        return Task::query()->create($data->toArray());
    }

    public function findForUser(int $taskId, int $userId): Task
    {
        return Task::query()
            ->where('user_id', $userId)
            ->findOrFail($taskId);
    }

    public function update(Task $task, TaskData $data): Task
    {
        $task->update($data->toArray());

        return $task->refresh();
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }

    /**
     * @param  array{status?: string, priority?: string, search?: string|null, sort_by?: string, sort_direction?: string}  $filters
     * @return Builder<Task>
     */
    private function filteredQueryForUser(int $userId, array $filters, bool $includeStatus = false): Builder
    {
        $query = Task::query()->where('user_id', $userId);

        if ($includeStatus && isset($filters['status']) && $filters['status'] !== 'todas') {
            $query->where('status', $filters['status'] === 'pendientes' ? 'Pendiente' : 'Completada');
        }

        if (isset($filters['priority']) && $filters['priority'] !== 'todas') {
            $query->where('priority', $filters['priority']);
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $search = strtr(mb_strtolower($search, 'UTF-8'), self::SEARCH_TRANSLITERATION);
            $pattern = "%{$search}%";

            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw($this->normalizedSearchColumn('title').' LIKE ?', [$pattern])
                    ->orWhereRaw($this->normalizedSearchColumn('description').' LIKE ?', [$pattern]);
            });
        }

        return $query;
    }

    private function normalizedSearchColumn(string $column): string
    {
        $expression = Task::query()->getQuery()->getGrammar()->wrap($column);

        foreach (self::SEARCH_TRANSLITERATION as $character => $replacement) {
            $expression = "REPLACE({$expression}, '{$character}', '{$replacement}')";
        }

        return "LOWER({$expression})";
    }

    /**
     * @param  Builder<Task>  $query
     * @param  array{sort_by?: string, sort_direction?: string}  $filters
     */
    private function applyOrdering(Builder $query, array $filters): void
    {
        $sortBy = $filters['sort_by'] ?? 'default';
        $direction = $filters['sort_direction'] ?? 'asc';

        if ($sortBy === 'created_at') {
            $query->orderBy('created_at', $direction)
                ->orderBy('id', $direction);

            return;
        }

        if ($sortBy === 'due_date') {
            $query->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date', $direction)
                ->orderBy('id', $direction);

            return;
        }

        if ($sortBy === 'priority') {
            $priorityOrder = $direction === 'asc'
                ? "CASE priority WHEN 'Baja' THEN 1 WHEN 'Media' THEN 2 WHEN 'Alta' THEN 3 ELSE 4 END ASC"
                : "CASE priority WHEN 'Alta' THEN 1 WHEN 'Media' THEN 2 WHEN 'Baja' THEN 3 ELSE 4 END ASC";

            $query->orderByRaw($priorityOrder)
                ->orderBy('id', $direction);

            return;
        }

        $query->orderByRaw("CASE status WHEN 'Pendiente' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE priority WHEN 'Alta' THEN 1 WHEN 'Media' THEN 2 WHEN 'Baja' THEN 3 ELSE 4 END")
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderByDesc('id');
    }
}

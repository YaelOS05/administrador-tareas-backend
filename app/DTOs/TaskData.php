<?php

namespace App\DTOs;

final readonly class TaskData
{
    /**
     * @param  array<string, bool>  $providedFields
     */
    private function __construct(
        private ?int $userId,
        private ?string $title,
        private ?string $description,
        private ?string $priority,
        private ?string $dueDate,
        private ?string $status,
        private array $providedFields,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromValidated(array $data, ?int $userId = null): self
    {
        return new self(
            userId: $userId,
            title: $data['title'] ?? null,
            description: $data['description'] ?? null,
            priority: $data['priority'] ?? null,
            dueDate: $data['due_date'] ?? null,
            status: $data['status'] ?? null,
            providedFields: array_fill_keys([
                ...array_keys($data),
                ...($userId === null ? [] : ['user_id']),
            ], true),
        );
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        $attributes = [
            'user_id' => $this->userId,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'due_date' => $this->dueDate,
            'status' => $this->status,
        ];

        return array_intersect_key($attributes, $this->providedFields);
    }
}

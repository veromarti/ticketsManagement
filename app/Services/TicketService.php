<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class TicketService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        //throw new \Exception('Prueba de webhook Discord para error 500');

        $query = Ticket::query()
            ->with(['user:id,name,email', 'device:id,name,type,serial_number']);

        foreach (['status', 'priority', 'user_id', 'device_id'] as $field) {
            if (!empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->latest()->paginate($perPage);
    }

    public function find(int $id): Ticket
    {
        return Ticket::with(['user:id,name,email', 'device:id,name,type,serial_number'])
            ->findOrFail($id);
    }

    public function create(array $data, User $author): Ticket
    {
        $ticket = Ticket::create([
            ...$data,
            'user_id'  => $author->id,
            'status'   => $data['status']   ?? 'open',
            'priority' => $data['priority'] ?? 'medium',
        ]);

        $this->logger->log(
            user: $author,
            action: 'ticket.created',
            description: "Ticket #{$ticket->id} created: {$ticket->title}",
            //metadata: ['ticket_id' => $ticket->id],
        );

        return $ticket->load(['user:id,name,email', 'device:id,name,type,serial_number']);
    }

    public function update(Ticket $ticket, array $data, User $actor): Ticket
    {
        if (isset($data['status'])) {
            if ($data['status'] === 'resolved' && $ticket->status !== 'resolved') {
                $data['resolved_at'] = now();
            } elseif ($data['status'] !== 'resolved' && $ticket->status === 'resolved') {
                $data['resolved_at'] = null;
            }
        }

        $ticket->update($data);

        $this->logger->log(
            user: $actor,
            action: 'ticket.updated',
            description: "Ticket #{$ticket->id} updated",
            //metadata: ['ticket_id' => $ticket->id, 'changes' => $data],
        );

        return $ticket->fresh(['user:id,name,email', 'device:id,name,type,serial_number']);
    }

    public function delete(Ticket $ticket, User $actor): void
    {
        $id = $ticket->id;
        $title = $ticket->title;
        $ticket->delete();

        $this->logger->log(
            user: $actor,
            action: 'ticket.deleted',
            description: "Ticket #{$id} removed: {$title}",
            //metadata: ['ticket_id' => $id],
        );
    }
}
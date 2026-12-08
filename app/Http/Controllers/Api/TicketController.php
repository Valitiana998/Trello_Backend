<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\Comment;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request, string $project)
    {
        $project = Project::findOrFail($project);
        $this->authorizeMember($project, $request);

        return response()->json(Ticket::where('project_id', (string) $project->getKey())->orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request, string $project)
    {
        $project = Project::findOrFail($project);
        $this->authorizeMember($project, $request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'status' => ['sometimes', 'in:À faire,En cours,En validation,Terminé'],
            'estimate_date' => ['required', 'date', 'after_or_equal:today'],
            'assignee_ids' => ['sometimes', 'array'],
            'assignee_ids.*' => ['string'],
        ]);
        $this->authorizeAssignees($project, $data['assignee_ids'] ?? []);
        $ticket = Ticket::create($data + [
            'project_id' => (string) $project->getKey(),
            'creator_id' => (string) $request->user()->getKey(),
            'status' => $data['status'] ?? 'À faire',
            'assignee_ids' => $data['assignee_ids'] ?? [],
        ]);

        return response()->json($ticket, 201);
    }

    public function update(Request $request, string $ticket)
    {
        $ticket = Ticket::findOrFail($ticket);
        $project = Project::findOrFail($ticket->project_id);
        $this->authorizeMember($project, $request);
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'status' => ['sometimes', 'required', 'in:À faire,En cours,En validation,Terminé'],
            'estimate_date' => ['sometimes', 'required', 'date'],
            'assignee_ids' => ['sometimes', 'array'],
            'assignee_ids.*' => ['string'],
        ]);
        if (array_key_exists('assignee_ids', $data)) {
            $this->authorizeAssignees($project, $data['assignee_ids']);
        }
        $ticket->fill($data);
        $ticket->save();

        return response()->json($ticket);
    }

    public function destroy(Request $request, string $ticket)
    {
        $ticket = Ticket::findOrFail($ticket);
        abort_unless((string) $ticket->creator_id === (string) $request->user()->getKey(), 403, 'Seul le créateur du ticket peut le supprimer.');
        Comment::where('ticket_id', (string) $ticket->getKey())->delete();
        $ticket->delete();

        return response()->noContent();
    }

    private function authorizeMember(Project $project, Request $request): void
    {
        $userId = (string) $request->user()->getKey();
        $isMember = (string) $project->owner_id === $userId || collect($project->members ?? [])
            ->contains(fn ($member) => (string) ($member['user_id'] ?? '') === $userId);
        abort_unless($isMember, 403, 'Vous ne faites pas partie de ce projet.');
    }

    private function authorizeAssignees(Project $project, array $assigneeIds): void
    {
        $availableIds = collect($project->members ?? [])->pluck('user_id')
            ->push((string) $project->owner_id)->map(fn ($id) => (string) $id);
        foreach ($assigneeIds as $assigneeId) {
            abort_unless($availableIds->contains((string) $assigneeId), 422, 'Chaque personne assignée doit appartenir au projet.');
        }
    }
}

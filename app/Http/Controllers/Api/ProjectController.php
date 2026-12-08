<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $userId = (string) $request->user()->getKey();
        $projects = Project::all()->filter(fn (Project $project) =>
            (string) $project->owner_id === $userId || collect($project->members ?? [])
                ->contains(fn ($member) => (string) ($member['user_id'] ?? '') === $userId)
        )->values();

        return response()->json($projects->map(fn (Project $project) => $this->withMemberDetails($project)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:3000'],
            'status' => ['sometimes', 'in:Actif,Inactif,Archivé'],
        ]);
        $project = Project::create($data + [
            'status' => $data['status'] ?? 'Actif',
            'owner_id' => (string) $request->user()->getKey(),
            'members' => [],
        ]);

        return response()->json($project, 201);
    }

    public function show(Request $request, string $project)
    {
        $project = Project::findOrFail($project);
        $this->authorizeMember($project, $request->user());

        return response()->json($this->withMemberDetails($project));
    }

    public function update(Request $request, string $project)
    {
        $project = Project::findOrFail($project);
        $this->authorizeManager($project, $request->user());
        $project->fill($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'description' => ['sometimes', 'required', 'string', 'max:3000'],
            'status' => ['sometimes', 'required', 'in:Actif,Inactif,Archivé'],
        ]));
        $project->save();

        return response()->json($project);
    }

    public function destroy(Request $request, string $project)
    {
        $project = Project::findOrFail($project);
        abort_unless((string) $project->owner_id === (string) $request->user()->getKey(), 403, 'Seul le propriétaire peut supprimer ce projet.');
        $tickets = Ticket::where('project_id', (string) $project->getKey())->get();
        foreach ($tickets as $ticket) {
            Comment::where('ticket_id', (string) $ticket->getKey())->delete();
            $ticket->delete();
        }
        $project->delete();

        return response()->noContent();
    }

    public function addMember(Request $request, string $project)
    {
        $project = Project::findOrFail($project);
        $this->authorizeManager($project, $request->user());
        $data = $request->validate([
            'email' => ['required', 'email'],
            'role' => ['required', 'in:admin,team'],
        ]);
        $member = User::where('email', $data['email'])->first();
        abort_unless($member, 404, 'Aucun utilisateur ne correspond à cet email.');
        $isOwner = (string) $project->owner_id === (string) $request->user()->getKey();
        abort_unless($isOwner || $data['role'] === 'team', 403, 'Seul le propriétaire peut nommer un administrateur.');
        $members = collect($project->members ?? [])
            ->reject(fn ($item) => (string) ($item['user_id'] ?? '') === (string) $member->getKey())
            ->push(['user_id' => (string) $member->getKey(), 'role' => $data['role']])
            ->values()->all();
        $project->members = $members;
        $project->save();

        return response()->json(['project' => $this->withMemberDetails($project), 'member' => $member->only(['_id', 'nom', 'prenom', 'email'])], 201);
    }

    public function removeMember(Request $request, string $project, string $user)
    {
        $project = Project::findOrFail($project);
        $this->authorizeManager($project, $request->user());
        $project->members = collect($project->members ?? [])
            ->reject(fn ($member) => (string) ($member['user_id'] ?? '') === $user)->values()->all();
        $project->save();

        return response()->noContent();
    }

    private function authorizeMember(Project $project, User $user): void
    {
        $userId = (string) $user->getKey();
        $isMember = (string) $project->owner_id === $userId || collect($project->members ?? [])
            ->contains(fn ($member) => (string) ($member['user_id'] ?? '') === $userId);
        abort_unless($isMember, 403, 'Vous ne faites pas partie de ce projet.');
    }

    private function authorizeManager(Project $project, User $user): void
    {
        $userId = (string) $user->getKey();
        $isManager = (string) $project->owner_id === $userId || collect($project->members ?? [])
            ->contains(fn ($member) => (string) ($member['user_id'] ?? '') === $userId && ($member['role'] ?? '') === 'admin');
        abort_unless($isManager, 403, 'Seuls le propriétaire et les administrateurs peuvent gérer ce projet.');
    }

    private function withMemberDetails(Project $project): Project
    {
        $members = collect($project->members ?? []);
        $ids = $members->pluck('user_id')->push((string) $project->owner_id)->filter()->unique()->values();
        $users = User::whereIn('_id', $ids->all())->get()->keyBy(fn (User $user) => (string) $user->getKey());
        $details = $members->map(function ($member) use ($users) {
            $user = $users->get((string) ($member['user_id'] ?? ''));
            return $user ? ['_id' => (string) $user->getKey(), 'nom' => $user->nom, 'prenom' => $user->prenom, 'email' => $user->email, 'role' => $member['role'] ?? 'team'] : null;
        })->filter()->values();
        $owner = $users->get((string) $project->owner_id);
        if ($owner) {
            $details->prepend(['_id' => (string) $owner->getKey(), 'nom' => $owner->nom, 'prenom' => $owner->prenom, 'email' => $owner->email, 'role' => 'owner']);
        }
        $project->setAttribute('member_details', $details);

        return $project;
    }
}

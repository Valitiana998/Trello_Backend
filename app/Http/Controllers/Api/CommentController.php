<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request, string $ticket)
    {
        $ticket = Ticket::findOrFail($ticket);
        $this->authorizeTicket($ticket, $request);
        $comments = Comment::where('ticket_id', (string) $ticket->getKey())->orderBy('created_at')->get();
        $authors = User::whereIn('_id', $comments->pluck('author_id')->all())->get(['_id', 'nom', 'prenom']);
        $names = $authors->keyBy(fn ($author) => (string) $author->getKey());

        return response()->json($comments->map(function (Comment $comment) use ($names) {
            $author = $names->get((string) $comment->author_id);
            return $comment->toArray() + ['author' => $author ? $author->only(['_id', 'nom', 'prenom']) : null];
        }));
    }

    public function store(Request $request, string $ticket)
    {
        $ticket = Ticket::findOrFail($ticket);
        $this->authorizeTicket($ticket, $request);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $comment = Comment::create($data + [
            'ticket_id' => (string) $ticket->getKey(),
            'author_id' => (string) $request->user()->getKey(),
        ]);

        return response()->json($comment->toArray() + ['author' => $request->user()->only(['_id', 'nom', 'prenom'])], 201);
    }

    public function update(Request $request, string $comment)
    {
        $comment = Comment::findOrFail($comment);
        abort_unless((string) $comment->author_id === (string) $request->user()->getKey(), 403, 'Seul l’auteur peut modifier ce commentaire.');
        $comment->body = $request->validate(['body' => ['required', 'string', 'max:3000']])['body'];
        $comment->save();

        return response()->json($comment);
    }

    public function destroy(Request $request, string $comment)
    {
        $comment = Comment::findOrFail($comment);
        abort_unless((string) $comment->author_id === (string) $request->user()->getKey(), 403, 'Seul l’auteur peut supprimer ce commentaire.');
        $comment->delete();

        return response()->noContent();
    }

    private function authorizeTicket(Ticket $ticket, Request $request): void
    {
        $project = Project::findOrFail($ticket->project_id);
        $userId = (string) $request->user()->getKey();
        $isMember = (string) $project->owner_id === $userId || collect($project->members ?? [])
            ->contains(fn ($member) => (string) ($member['user_id'] ?? '') === $userId);
        abort_unless($isMember, 403, 'Vous ne faites pas partie de ce projet.');
    }
}

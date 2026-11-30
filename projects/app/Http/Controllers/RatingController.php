<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    public function complete(Request $request, Project $project)
    {
        DB::transaction(function () use ($request, $project) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->authorizeOwner($request, $project);
            abort_unless($project->status === 'ditutup' && $project->bids()->where('is_winner', true)->exists(), 403);
            if (!$project->completed_at) {
                $project->completed_at = now();
                $project->save();
            }
        });
        return redirect()->route('projects.show', $project)->with('success', 'Proyek ditandai selesai.');
    }

    public function store(Request $request, Project $project)
    {
        $this->authorizeOwner($request, $project);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($request, $project, $data) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->authorizeOwner($request, $project);
            abort_unless($project->status === 'ditutup' && $project->completed_at, 403);
            $winner = $project->bids()->where('is_winner', true)->firstOrFail();
            abort_if($project->rating()->exists(), 409, 'Proyek sudah diberi rating.');
            // Eloquent menggunakan parameter binding; ID developer ditentukan server.
            $project->rating()->create([
                'developer_id' => $winner->developer_id,
                'rating' => $data['rating'],
                'review' => $data['review'] ?? null,
            ]);
        });
        return redirect()->route('projects.show', $project)->with('success', 'Rating berhasil diberikan.');
    }

    private function authorizeOwner(Request $request, Project $project): void
    {
        abort_unless($request->user()->role === 'klien' && $request->user()->id === $project->client_id, 403);
    }
}

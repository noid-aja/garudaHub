<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingDeveloperTest extends TestCase
{
    use RefreshDatabase;

    public function test_rating_requires_owner_completion_and_valid_score(): void
    {
        $owner = User::factory()->create(['role' => 'klien']);
        $other = User::factory()->create(['role' => 'klien']);
        $developer = User::factory()->create(['role' => 'developer']);
        $project = Project::create(['client_id' => $owner->id, 'judul' => 'Uji rating', 'deskripsi' => 'Uji', 'kategori' => 'Web', 'budget_min' => 100, 'budget_max' => 200, 'batas_lelang' => today()->addDay(), 'status' => 'ditutup']);
        Bid::create(['project_id' => $project->id, 'developer_id' => $developer->id, 'harga' => 150, 'durasi' => 1, 'proposal' => 'Uji', 'is_winner' => true]);
        $route = route('ratings.store', $project);
        $complete = route('projects.complete', $project);
        $this->post($route, ['rating' => 5])->assertRedirect(route('login'));
        $this->actingAs($other)->post($complete)->assertForbidden();
        $this->post($route, ['rating' => 5])->assertForbidden();
        $this->actingAs($owner)->post($route, ['rating' => 5])->assertForbidden();
        $this->post($complete)->assertRedirect(route('projects.show', $project));
        $this->post($route, ['rating' => 6])->assertSessionHasErrors('rating');
        $review = '<script>alert(1)</script>';
        $this->post($route, ['rating' => 5, 'review' => $review, 'developer_id' => $other->id])->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseHas('ratings', ['project_id' => $project->id, 'developer_id' => $developer->id, 'rating' => 5]);
        $this->post($route, ['rating' => 1])->assertStatus(409);
        $this->get(route('projects.show', $project))->assertOk()->assertSee($review)->assertDontSee($review, false);
        $this->actingAs($developer)->get(route('dashboard.developer'))->assertOk()->assertSee('5.0/5');
    }
}

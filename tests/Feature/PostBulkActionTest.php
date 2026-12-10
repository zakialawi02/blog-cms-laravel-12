<?php

use App\Models\Article;
use App\Models\User;

function bulkAction(User $user, string $action, array $ids)
{
    return test()->actingAs($user)->postJson('/dashboard/posts/bulk-action', [
        'action' => $action,
        'ids' => $ids,
    ]);
}

it('moves the selected posts to trash', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $posts = Article::factory()->count(3)->create();

    bulkAction($admin, 'delete', $posts->take(2)->pluck('id')->all())
        ->assertOk()
        ->assertJson(['processed' => 2, 'skipped' => 0]);

    expect(Article::count())->toBe(1)
        ->and(Article::onlyTrashed()->count())->toBe(2);
});

it('sets the selected posts to draft and keeps the published date', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $published = Article::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);
    $pending = Article::factory()->create(['status' => 'pending', 'published_at' => now()]);

    bulkAction($admin, 'draft', [$published->id, $pending->id])
        ->assertOk()
        ->assertJson(['processed' => 2]);

    expect($published->fresh()->status)->toBe('draft')
        ->and($published->fresh()->published_at)->not->toBeNull()
        ->and($pending->fresh()->status)->toBe('draft')
        ->and($pending->fresh()->published_at)->toBeNull();
});

it('publishes with the current date when none is set and keeps an existing date', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $draft = Article::factory()->create(['status' => 'draft', 'published_at' => null]);
    $scheduledAt = now()->addWeek()->startOfSecond();
    $scheduled = Article::factory()->create(['status' => 'draft', 'published_at' => $scheduledAt]);
    $pastAt = now()->subMonth()->startOfSecond();
    $previouslyLive = Article::factory()->create(['status' => 'draft', 'published_at' => $pastAt]);

    bulkAction($admin, 'publish', [$draft->id, $scheduled->id, $previouslyLive->id])
        ->assertOk()
        ->assertJson(['processed' => 3])
        ->assertJsonFragment(['message' => '3 post(s) published.']);

    expect($draft->fresh()->status)->toBe('published')
        ->and(abs($draft->fresh()->published_at->diffInSeconds(now())))->toBeLessThan(60)
        ->and($previouslyLive->fresh()->published_at->equalTo($pastAt))->toBeTrue()
        ->and($scheduled->fresh()->status)->toBe('published')
        ->and($scheduled->fresh()->published_at->equalTo($scheduledAt))->toBeTrue();
});

it('sends a writer\'s posts to review and leaves published ones live', function () {
    $writer = User::factory()->create(['role' => 'writer']);
    $draft = Article::factory()->create(['user_id' => $writer->id, 'status' => 'draft', 'published_at' => null]);
    $live = Article::factory()->create(['user_id' => $writer->id, 'status' => 'published', 'published_at' => now()->subDay()]);

    bulkAction($writer, 'publish', [$draft->id, $live->id])
        ->assertOk()
        ->assertJsonFragment(['message' => '2 post(s) submitted for review.']);

    expect($draft->fresh()->status)->toBe('pending')
        ->and($draft->fresh()->published_at)->toBeNull()
        ->and($live->fresh()->status)->toBe('published');
});

it('skips posts a writer does not own', function () {
    $writer = User::factory()->create(['role' => 'writer']);
    $own = Article::factory()->create(['user_id' => $writer->id]);
    $other = Article::factory()->create();

    bulkAction($writer, 'delete', [$own->id, $other->id])
        ->assertOk()
        ->assertJson(['processed' => 1, 'skipped' => 1]);

    expect($own->fresh()->trashed())->toBeTrue()
        ->and($other->fresh()->trashed())->toBeFalse();
});

it('does not let an admin trash posts of other users', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $post = Article::factory()->create();

    bulkAction($admin, 'delete', [$post->id])->assertForbidden();

    expect($post->fresh()->trashed())->toBeFalse();
});

it('restores and permanently deletes trashed posts', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    [$a, $b] = Article::factory()->count(2)->create()->all();
    $a->delete();
    $b->delete();

    bulkAction($admin, 'restore', [$a->id])->assertOk();
    bulkAction($admin, 'force-delete', [$b->id])->assertOk();

    expect($a->fresh()->trashed())->toBeFalse()
        ->and(Article::withTrashed()->find($b->id))->toBeNull();
});

it('rejects an unknown action', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $post = Article::factory()->create();

    bulkAction($admin, 'archive', [$post->id])->assertUnprocessable();
});

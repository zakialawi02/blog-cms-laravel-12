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

    bulkAction($admin, 'publish', [$post->id])->assertUnprocessable();
});

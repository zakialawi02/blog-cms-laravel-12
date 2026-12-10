<?php

use App\Models\Article;
use App\Models\User;

/**
 * POST /dashboard/posts/{post:slug}/approve is the review step for writers'
 * pending posts. The route group allows writers in, so the controller itself
 * must restrict approving to superadmin and admin and validate the status.
 */

function pendingPost(array $attributes = []): Article
{
    return Article::factory()->create(array_merge([
        'status' => 'pending',
        'published_at' => null,
    ], $attributes));
}

it('forbids a writer from approving a post', function () {
    $writer = User::factory()->create(['role' => 'writer']);
    $post = pendingPost();

    $this->actingAs($writer)
        ->post(route('admin.posts.approve', $post->slug), ['status' => 'published'])
        ->assertForbidden();

    $post->refresh();
    expect($post->status)->toBe('pending');
    expect($post->published_at)->toBeNull();
});

it('forbids a writer from approving their own pending post', function () {
    $writer = User::factory()->create(['role' => 'writer']);
    $post = pendingPost(['user_id' => $writer->id]);

    $this->actingAs($writer)
        ->post(route('admin.posts.approve', $post->slug), ['status' => 'published'])
        ->assertForbidden();

    expect($post->refresh()->status)->toBe('pending');
});

it('lets an admin publish a pending post', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $post = pendingPost();

    $this->actingAs($admin)
        ->post(route('admin.posts.approve', $post->slug), ['status' => 'published'])
        ->assertRedirect(route('admin.posts.index'));

    $post->refresh();
    expect($post->status)->toBe('published');
    expect($post->published_at)->not->toBeNull();
});

it('lets a superadmin approve and defaults the status to published', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $post = pendingPost();

    $this->actingAs($superadmin)
        ->post(route('admin.posts.approve', $post->slug))
        ->assertRedirect(route('admin.posts.index'));

    expect($post->refresh()->status)->toBe('published');
});

it('keeps an existing published_at when approving', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $scheduled = now()->addDays(3)->startOfSecond();
    $post = pendingPost(['published_at' => $scheduled]);

    $this->actingAs($admin)
        ->post(route('admin.posts.approve', $post->slug), ['status' => 'published'])
        ->assertRedirect();

    expect($post->refresh()->published_at->equalTo($scheduled))->toBeTrue();
});

it('lets an admin send a pending post back to draft', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $post = pendingPost();

    $this->actingAs($admin)
        ->post(route('admin.posts.approve', $post->slug), ['status' => 'draft'])
        ->assertRedirect(route('admin.posts.index'));

    $post->refresh();
    expect($post->status)->toBe('draft');
    expect($post->published_at)->toBeNull();
});

it('rejects an invalid status', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $post = pendingPost();

    $this->actingAs($admin)
        ->post(route('admin.posts.approve', $post->slug), ['status' => 'archived'])
        ->assertSessionHasErrors('status');

    expect($post->refresh()->status)->toBe('pending');
});

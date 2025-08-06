<?php

use App\Models\Document;
use App\Models\DocumentPage;
use App\Models\Query as QueryModel;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('user can perform semantic search', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $document = Document::factory()->create([
        'user_id' => $user->id,
    ]);

    DocumentPage::factory()->create([
        'document_id' => $document->id,
        'page_number' => 1,
        'content' => 'This is a test document about artificial intelligence and machine learning.',
        'embedding' => array_fill(0, 1536, 0.1), // Mock 1536-dimensional embedding
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/query', [
        'query' => 'What is artificial intelligence?',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'query',
            'results',
            'total_results',
        ]);
});

test('user can view query history', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    QueryModel::factory()->create([
        'user_id' => $user->id,
        'query' => 'Test query',
        'results' => [],
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/query/history');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'queries',
        ]);
});

test('search requires authentication', function () {
    $response = $this->postJson('/api/query', [
        'query' => 'Test query',
    ]);

    $response->assertStatus(401);
});

test('search validates query input', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/query', [
        'query' => '', // Empty query
    ]);

    $response->assertStatus(422);
});

test('search validates query length', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/query', [
        'query' => str_repeat('a', 1001), // Too long query
    ]);

    $response->assertStatus(422);
});

test('search returns empty results when no documents exist', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/query', [
        'query' => 'Test query',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'total_results' => 0,
        ]);
});

test('search respects language header', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
        'Accept-Language' => 'es',
    ])->postJson('/api/query', [
        'query' => 'Test query',
    ]);

    $response->assertStatus(200);
});

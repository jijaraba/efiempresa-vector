<?php

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('user can upload pdf document', function () {
    Storage::fake('public');
    
    $user = User::factory()->create();
    $token = auth()->login($user);

    $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/documents/upload', [
        'file' => $file,
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'document' => [
                'id',
                'name',
                'original_filename',
                'file_path',
                'total_pages',
                'language',
                'user_id',
                'pages',
            ],
        ]);

    $this->assertDatabaseHas('documents', [
        'name' => 'document',
        'user_id' => $user->id,
    ]);
});

test('user can list their documents', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    Document::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/documents');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'documents',
        ]);
});

test('user can view specific document', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $document = Document::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/documents/'.$document->id);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'document' => [
                'id',
                'name',
                'original_filename',
                'file_path',
                'total_pages',
                'language',
                'user_id',
                'pages',
            ],
        ]);
});

test('user cannot view another user document', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $token = auth()->login($user1);

    $document = Document::factory()->create([
        'user_id' => $user2->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/documents/'.$document->id);

    $response->assertStatus(403);
});

test('user can delete their document', function () {
    Storage::fake('public');
    
    $user = User::factory()->create();
    $token = auth()->login($user);

    $document = Document::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->deleteJson('/api/documents/'.$document->id);

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Document deleted successfully',
        ]);

    $this->assertDatabaseMissing('documents', [
        'id' => $document->id,
    ]);
});

test('user cannot delete another user document', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $token = auth()->login($user1);

    $document = Document::factory()->create([
        'user_id' => $user2->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->deleteJson('/api/documents/'.$document->id);

    $response->assertStatus(403);
});

test('upload requires authentication', function () {
    $response = $this->postJson('/api/documents/upload');

    $response->assertStatus(401);
});

test('upload validates file type', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $file = UploadedFile::fake()->create('document.txt', 100, 'text/plain');

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->postJson('/api/documents/upload', [
        'file' => $file,
    ]);

    $response->assertStatus(422);
});

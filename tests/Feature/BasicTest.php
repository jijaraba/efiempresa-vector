<?php

test('api is accessible', function () {
    $response = $this->getJson('/api/user');
    
    $response->assertStatus(401); // Should return 401 because no auth
});

test('swagger documentation is accessible', function () {
    $response = $this->get('/docs');
    
    $response->assertStatus(200);
}); 
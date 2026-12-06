<?php

// T-01 · GET /api/v1/health is public and responds {"status":"ok"}.
it('responds ok without a token', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

<?php

it('redirects unauthenticated users from home to login', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});

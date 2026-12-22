<?php

test('halaman registrasi mengembalikan 404', function () {
    $this->get('/register')->assertNotFound();
});

test('pengiriman formulir registrasi mengembalikan 404', function () {
    $this->post('/register', [
        'name' => 'Penguji',
        'email' => 'penguji@example.com',
        'password' => 'PasswordKuat123!',
        'password_confirmation' => 'PasswordKuat123!',
    ])->assertNotFound();
});

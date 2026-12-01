<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Models\User;

final class ProfileController extends AppController
{
    public function index(): void
    {
        $userId = Session::userId();

        if (null === $userId) {
            $this->redirect('/login');
        }

        $user = User::findById($userId);

        if (null === $user) {
            $this->redirect('/login');
        }

        $this->render('profile', [
            'pageTitle' => 'Your profile',
            'profileUser' => $user->username,
        ]);
    }

    public function show(string $username): void
    {
        $this->render('profile', [
            'pageTitle' => 'Profile',
            'profileUser' => $username,
        ]);
    }
}

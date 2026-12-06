<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Repositories\UserRepository;

final class ProfileController extends AppController
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
    ) {}

    public function index(): void
    {
        $userId = Session::userId();

        if (null === $userId) {
            $this->redirect('/login');
        }

        $user = $this->users->findById($userId);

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

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\RememberMe;
use App\Core\Session;
use App\Repositories\UserRepository;

final class AuthController extends AppController
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly RememberMe $remember = new RememberMe(),
    ) {}

    public function login(): void
    {
        $formError = null;

        if ($this->isPost()) {
            $user = $this->users->findByLogin(trim($this->input('login')));

            if (
                null === $user
                || null === $user->passwordHash
                || !password_verify($this->input('password'), $user->passwordHash)
            ) {
                $formError = 'Invalid login or password.';
            } else {
                $this->users->touchLastLogin($user->id);

                $this->remember->clear();

                if ('on' === $this->input('remember-me')) {
                    $this->remember->issue($user->id);
                }

                Session::login($user->id);
                $this->redirect('/profile');
            }
        }

        $this->render('login', [
            'pageTitle' => 'Login',
            'activeTab' => 'sign-in',
            'formError' => $formError,
            'values' => $this->inputs(['login', 'password', 'remember-me']),
        ]);
    }

    public function register(): void
    {
        $formError = null;

        if ($this->isPost()) {
            $username = trim($this->input('login'));
            $email = trim($this->input('email'));
            $password = $this->input('password');
            $confirmPassword = $this->input('confirm-password');

            if ($password !== $confirmPassword) {
                $formError = 'Passwords do not match.';
            } elseif ('' === $username || '' === $email || '' === $password) {
                $formError = 'Please fill in all fields.';
            } elseif (1 !== preg_match('/^[A-Za-z0-9_.-]{3,32}$/', $username)) {
                $formError = 'Username must be 3-32 characters using letters, digits, ".", "_" or "-".';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $formError = 'Please enter a valid email address.';
            } elseif ($this->users->usernameExists($username)) {
                $formError = 'That username is already taken.';
            } elseif ($this->users->emailExists($email)) {
                $formError = 'That email is already registered.';
            } else {
                $user = $this->users->create($username, $email, password_hash($password, PASSWORD_DEFAULT));

                $this->users->touchLastLogin($user->id);
                $this->remember->clear();

                Session::login($user->id);
                $this->redirect('/profile');
            }
        }

        $this->render('login', [
            'pageTitle' => 'Register',
            'activeTab' => 'register',
            'formError' => $formError,
            'values' => $this->inputs(['login', 'email', 'password', 'confirm-password']),
        ]);
    }

    public function logout(): void
    {
        $this->remember->clear();
        Session::logout();

        $this->redirect('/');
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Models\User;

final class AuthController extends AppController
{
    public function login(): void
    {
        $formError = null;

        if ($this->isPost()) {
            $user = User::findByLogin(trim($this->input('login')));

            if (null === $user || !password_verify($this->input('password'), $user->passwordHash)) {
                $formError = 'Invalid login or password.';
            } else {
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
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $formError = 'Please enter a valid email address.';
            } elseif (User::usernameExists($username)) {
                $formError = 'That username is already taken.';
            } elseif (User::emailExists($email)) {
                $formError = 'That email is already registered.';
            } else {
                $user = User::create($username, $email, password_hash($password, PASSWORD_DEFAULT));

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
}

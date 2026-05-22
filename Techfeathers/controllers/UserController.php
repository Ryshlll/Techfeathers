<?php
// controllers/UserController.php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../includes/auth.php';

class UserController extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new UserModel();
    }

    public function index()
    {
        // =========================
        // ADMIN ONLY
        // =========================
        require_admin();

        $message = '';

        // =========================
        // HANDLE FORM SUBMIT
        // =========================
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $email = trim($_POST['email'] ?? '');

            $name = trim($_POST['name'] ?? '');

            $password = trim($_POST['password'] ?? '');

            $role = trim($_POST['role'] ?? 'staff');

            // =========================
            // VALIDATION
            // =========================
            if (
                empty($email) ||
                empty($name) ||
                empty($password)
            ) {

                $message = 'Please fill in all fields.';
            }

            // =========================
            // CHECK DUPLICATE EMAIL
            // =========================
            elseif ($this->model->getUserByEmail($email)) {

                $message = 'Email already exists.';
            }

            // =========================
            // CREATE USER
            // =========================
            else {

                // Hash password
                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Save user
                $this->model->addUser(
                    $email,
                    $hash,
                    $name,
                    $role
                );

                $message = 'User created successfully.';
            }
        }

        // =========================
        // VIEW DATA
        // =========================
        $data = [

            'message' => $message,

            'users' => $this->model->getUsers(),

            'pageTitle' => 'Users',

            'pageDescription' =>
                'Show all registered account and their roles in the system.',

            'activeNav' => 'users'
        ];

        // =========================
        // RENDER VIEW
        // =========================
        return $this->render('user', $data);
    }
}
?>
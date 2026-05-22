<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| REQUIRED FILES
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/UserModel.php';

/*
|--------------------------------------------------------------------------
| REQUIRE LOGIN
|--------------------------------------------------------------------------
*/

function require_login() {

    if (empty($_SESSION['user'])) {

        header('Location: ' . BASE_URL . '/index.php');

        exit();
    }
}

/*
|--------------------------------------------------------------------------
| CURRENT USER
|--------------------------------------------------------------------------
*/

function current_user() {

    return $_SESSION['user'] ?? null;
}

/*
|--------------------------------------------------------------------------
| CHECK ROLE
|--------------------------------------------------------------------------
*/

function has_role($roles) {

    $user = current_user();

    if (!$user) {
        return false;
    }

    if (!is_array($roles)) {
        $roles = [$roles];
    }

    return in_array(
        $user['role'],
        $roles,
        true
    );
}

/*
|--------------------------------------------------------------------------
| REQUIRE ROLE
|--------------------------------------------------------------------------
*/

function require_role($roles) {

    require_login();

    if (!has_role($roles)) {

        header('Location: ' . BASE_URL . '/dashboard.php');

        exit();
    }
}

/*
|--------------------------------------------------------------------------
| REQUIRE ADMIN
|--------------------------------------------------------------------------
*/

function require_admin() {

    require_role('admin');
}

function require_staff() {

    require_role('staff');
}

/*
|--------------------------------------------------------------------------
| LOGIN USER
|--------------------------------------------------------------------------
*/

function login_user($email, $password) {

    $userModel = new UserModel();

    $user = $userModel->getUserByEmail($email);

    /*
    |--------------------------------------------------------------------------
    | VERIFY PASSWORD
    |--------------------------------------------------------------------------
    */

    if (
        $user &&
        password_verify($password, $user['password'])
    ) {

        session_regenerate_id(true);


        unset($user['password']);

        $_SESSION['user'] = $user;


        $_SESSION['user_id'] =
            $user['id'];

        $_SESSION['name'] =
            $user['name'];

        $_SESSION['email'] =
            $user['email'];

        $_SESSION['role'] =
            $user['role'];

        return true;
    }

    return false;
}


function register_user(
    $email,
    $password,
    $name,
    $role = 'customer'
) {

    $userModel = new UserModel();

    if (
        $userModel->getUserByEmail($email)
    ) {

        return false;
    }

    $hashedPassword =
        password_hash(
            $password,
            PASSWORD_DEFAULT
        );

    return $userModel->addUser(
        $email,
        $hashedPassword,
        $name,
        $role
    );
}


function logout_user() {


    $_SESSION = [];


    if (ini_get('session.use_cookies')) {

        $params =
            session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }


    session_destroy();
}

?>
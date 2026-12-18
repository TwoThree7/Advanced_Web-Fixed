<?php
session_start();
$title = 'Register';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $dartsName = trim($_POST['darts-name'] ?? '');
    $password  = $_POST['password'] ?? '';

    $conn = new PDO('mysql:host=db;dbname=webdev;charset=utf8mb4', 'student', 'secret');
    $statement = $conn->prepare(
        'INSERT INTO myUsers (name, darts_name, email, password,avatar)
         VALUES (:name, :darts_name, :email, :password,:avatar)'
    );
    $statement->execute([
        ':name'       => $name,
        ':darts_name' => $dartsName,
        ':email'      => $email,
        ':password'   => password_hash($password, PASSWORD_DEFAULT),
        ':avatar' =>  random_int(1, 20),
    ]);

    header('Location: register.php');
    exit;
}

ob_start(); ?>
<section class="my-tile-no-rot">
    <h1 class="tile-title">Register</h1>
    <p class="tile-subtitle">Create an account to play others, track your stats and improve your skills.</p>

    <form method="post" action="register.php">
        <input class="my-input" type="text" name="username" placeholder="Username">
        <input class="my-input" type="password" name="password" placeholder="Password">
        <input class="my-input" type="email" name="email" placeholder="Email">
        <input class="my-input" type="text" name="darts-name" placeholder="Darts name">
        <button class="my-badge-b" type="submit">Register</button>
    </form>
    <p class="subtle m-3">Already have an account login in here </p>
    <a class="my-badge-b" href="/login.php">Login</a>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/Views/Layout.php';

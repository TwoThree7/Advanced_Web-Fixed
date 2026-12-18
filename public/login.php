<?php
session_start();
$title = 'Login';

$conn = new PDO("mysql:host=db;dbname=webdev", "student", "secret");

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //collect form info
    $name = trim($_POST['username'] ?? ''); //teneray operator for validation
    $password = $_POST['password'] ?? '';
    $query = $conn->prepare("SELECT * FROM myUsers WHERE name = :name");
    $query->execute([':name' => $name]);

    $user = $query->fetch(PDO::FETCH_ASSOC);
    // echo "<script>console.log(': " . password_hash($user['password'], PASSWORD_DEFAULT) . "');</script>";
    // if ($user && ($password === password_hash($user['password'], PASSWORD_DEFAULT))) {
    // echo "<script>console.log(': " . $password . "');</script>";
    // echo "<script>console.log(" . $user['password'] . ");</script>";
    if ($user && ($password === $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['userId'] = $user['userId'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['avatar'] = (int) $user['avatar'];
    } else {
        $error = 'Incorrect username or password.';
    }
}
ob_start();
?>



<section class="my-tile-no-rot">
    <h1 class="tile-title">Login</h1>
    <p class="tile-subtitle">
        Log in to an existing account
    </p>

    <form method="post" action="login.php">
        <?php if ($error !== ''): ?>
            <p style="color: red; margin-bottom:20px"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <input type="text" class="my-input my-responsive-input" name="username" placeholder="Username" id="username-input">
        <input type="password" class="my-input my-responsive-input" name="password" placeholder="Password" id="password-input">
        <button type="submit" class="my-badge-b my-responsive-input" id="login">login</button>
    </form>
    <p class="subtle m-3 ">Do not have an account register here</p>
    <a class="my-badge-b my-responsive-input" href="/register.php">Register</a>
</section>
<?php
$content = ob_get_clean();
ob_start(); ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="/Scripts/loginScript.js"></script>

<?php $scripts = ob_get_clean();
require __DIR__ . '/Views/Layout.php'; ?>
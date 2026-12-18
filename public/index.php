<?php
session_start();
$title = 'Index';

ob_start(); ?>
<div class="mx-auto max-w-5xl">
    <h1 class="my-hero-text">Welcome</h1>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <section class="my-tile" id="start-game-tile">
            <h2 class="tile-title">Start A Game</h2>
            <p class="tile-subtitle">
                Play against others in <span class="bold">Knockout</span> or
                <span class="bold">Round Robin</span> format.
            </p>
            <a class="my-badge-b my-responsive-input" href="/Controllers/GameController.php">Start A Match</a>
        </section>

        <section class="my-tile" id="register-login-tile">
            <h2 class="tile-title">Register Or Log In</h2>
            <p class="tile-subtitle">
                Register for an account or login to an existing account
            </p>
            <a class="my-badge-b m-2 my-responsive-input" href="/register.php">Register</a>
            <a class="my-badge-b my-responsive-input" href="/login.php">Login</a>
        </section>
    </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/Views/Layout.php';

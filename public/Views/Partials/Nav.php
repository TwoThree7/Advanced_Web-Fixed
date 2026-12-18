<?php
$currentUser = $_SESSION['name'] ?? null;
$avatar = (int) ($_SESSION['avatar'] ?? 1);
//grt the users active tab
?>
<nav class="site-nav">
    <div class="nav-container drop-shadow-lg">
        <div class="site-links">
            <a href="/index.php" class="nav-links <?= ($title === 'Index') ? 'active' : '' ?>">Darts app</a>
            <a class="nav-links <?= ($title === 'Start A Match') ? 'active' : '' ?>" href=" /Controllers/GameController.php">Start a Match</a>
            <a class="nav-links <?= ($title === 'Profile') ? 'active' : '' ?>" href="/Controllers/ProfileController.php">Profile</a><?php if ($currentUser): ?>
                <img class="nav-avatar" src="/avatars/avatar-<?= $avatar ?>.svg" alt="" width="40" height="40">
            <?php else: ?>
                <a href="/login.php">Login</a>
                <a href="/register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>

</nav>
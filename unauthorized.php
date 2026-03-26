<?php
$pageTitle = 'Unauthorized';
require_once 'config/config.php';
?>
<?php include 'includes/header.php'; ?>

<main class="container" style="padding: 4rem 1rem; text-align: center;">
    <div style="max-width: 500px; margin: 0 auto;">
        <div style="font-size: 6rem; color: var(--danger); margin-bottom: 1rem;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h1 style="font-size: 2rem; margin-bottom: 1rem;">Access Denied</h1>
        <p style="color: var(--gray-500); margin-bottom: 2rem;">
            You do not have permission to access this page.
        </p>
        <a href="<?php echo BASE_URL; ?>" class="btn btn-primary">
            <i class="fas fa-home"></i> Go to Homepage
        </a>
    </div>
</main>

<?php include 'includes/footer.php'; ?>

<!DOCTYPE html>
<html lang="it">
    <head>
        <?php require __DIR__ . '/../commonParts/baseHead.php'; ?>
    </head>
    <body>
        <header>
            <h1>Index</h1>
        </header>
        <nav>
            <?php require __DIR__ . '/../commonParts/menu.php'; ?>
        </nav>
        <section class="d-flex align-items-center flex-column">
            <h1>Other - Index</h1>
            <?php echo $rememberMeRequested ? 'remember me is requested' : 'remember me is not requested'; ?>
        </section>
        <footer>
            <?php require __DIR__ . '/../commonParts/footer.php'; ?>
        </footer>
    </body>
</html>
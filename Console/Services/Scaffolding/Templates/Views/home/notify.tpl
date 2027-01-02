<!DOCTYPE html>
<html lang="{{htmlLanguage}}">
    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars($notifyTitle) ?> - {{projectName}}</title>
    </head>
    <body>
        <h1><?= htmlspecialchars($notifyTitle) ?></h1>
        <p><?= htmlspecialchars($message) ?></p>
        <a href="/"><?= htmlspecialchars($backToHome) ?></a>
    </body>
</html>

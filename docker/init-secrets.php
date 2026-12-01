<?php

declare(strict_types=1);

umask(0077);

foreach (['app-secret', 'mysql-password', 'mysql-root-password', 'demo-password'] as $secret) {
    $path = '/run/mediatheques/'.$secret;
    if (is_file($path)) {
        if (filesize($path) === 64) {
            continue;
        }
        fwrite(STDERR, 'Fichier de secret invalide : '.$secret.PHP_EOL);
        exit(1);
    }

    $tempPath = $path.'.tmp';
    if (file_put_contents($tempPath, bin2hex(random_bytes(32))) !== 64 || !rename($tempPath, $path)) {
        fwrite(STDERR, 'Impossible de créer le fichier '.$secret.PHP_EOL);
        exit(1);
    }
}

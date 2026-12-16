<?php
declare(strict_types=1);

function getGeetapanAuthConfig(): ?array
{
    $configPath = __DIR__ . '/auth-config.local.php';
    if (is_file($configPath)) {
        $config = require $configPath;
        if (
            !is_array($config)
            || !isset($config['name'], $config['username'], $config['password_hash'])
            || !is_string($config['name'])
            || !is_string($config['username'])
            || !is_string($config['password_hash'])
        ) {
            error_log('The local Geetapan Na auth configuration is invalid.');
            return null;
        }

        return $config;
    }

    $username = getenv('GEETAPAN_USERNAME');
    $passwordHash = getenv('GEETAPAN_PASSWORD_HASH');
    if ($username === false || $username === '' || $passwordHash === false || $passwordHash === '') {
        return null;
    }

    return [
        'name' => 'Administrator',
        'username' => $username,
        'password_hash' => $passwordHash,
    ];
}

function saveGeetapanAuthConfig(array $config): void
{
    $configPath = __DIR__ . '/auth-config.local.php';
    $temporaryPath = $configPath . '.' . bin2hex(random_bytes(8)) . '.tmp';
    $contents = "<?php\nreturn " . var_export($config, true) . ";\n";

    if (file_put_contents($temporaryPath, $contents, LOCK_EX) === false) {
        throw new RuntimeException('Unable to write the temporary auth configuration.');
    }

    if (!rename($temporaryPath, $configPath)) {
        unlink($temporaryPath);
        throw new RuntimeException('Unable to replace the local auth configuration.');
    }
}

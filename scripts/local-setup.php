<?php

/**
 * First-time local setup after `git clone` (run via `composer run setup`).
 *
 * Safe to re-run: it never overwrites an existing .env, never replaces an existing
 * APP_KEY (that would log everyone out and break PAN hashes), and seeds only on the
 * run that created .env.
 */
$root = dirname(__DIR__);
chdir($root);

$php = escapeshellarg(PHP_BINARY);
$run = function (string $cmd) use ($php): void {
    echo "\n> php {$cmd}\n";
    passthru("{$php} {$cmd}", $code);
    if ($code !== 0) {
        fwrite(STDERR, "\nSetup stopped: `php {$cmd}` failed (exit {$code}).\n");
        exit($code);
    }
};

// 1. .env with local-development values (.env.example holds the production defaults).
$freshEnv = false;
if (! file_exists('.env')) {
    $env = file_get_contents('.env.example');
    $local = [
        'APP_ENV' => 'local',
        'APP_DEBUG' => 'true',
        'APP_URL' => 'http://127.0.0.1:8000',
        'DB_CONNECTION' => 'sqlite',
        'SESSION_SECURE_COOKIE' => 'false',
        'FORCE_HTTPS' => 'false',
        'MAIL_MAILER' => 'log',
        'ADMIN_EMAIL' => 'admin@demo.test',
        'ADMIN_PASSWORD' => 'ChangeMe-Local-123',
        'SEED_DEMO_DATA' => 'true',
    ];
    foreach ($local as $key => $value) {
        $line = "{$key}={$value}";
        $env = preg_match("/^{$key}=.*$/m", $env)
            ? preg_replace("/^{$key}=.*$/m", $line, $env)
            : rtrim($env)."\n{$line}\n";
    }
    // SQLite needs no host/user/password: comment the MySQL lines out.
    $env = preg_replace('/^(DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=)/m', '# $1', $env);
    file_put_contents('.env', $env);
    $freshEnv = true;
    echo "Created .env for local development (SQLite, emails written to the log).\n";
} else {
    echo ".env already exists: left unchanged.\n";
}

// 2. APP_KEY, only if empty.
if (! preg_match('/^APP_KEY=\S+/m', file_get_contents('.env'))) {
    $run('artisan key:generate --ansi');
}

// 3. SQLite database file.
if (preg_match('/^DB_CONNECTION=sqlite\s*$/m', file_get_contents('.env')) && ! file_exists('database/database.sqlite')) {
    touch('database/database.sqlite');
    echo "Created database/database.sqlite\n";
}

// 4. Tables, then demo data on first setup only.
$run('artisan migrate --force --ansi');
if ($freshEnv) {
    $run('artisan db:seed --force --ansi');
}

// 5. Icon cache keeps the admin panel fast (safe in development).
$run('artisan icons:cache');

echo "\nLocal setup complete.\n";

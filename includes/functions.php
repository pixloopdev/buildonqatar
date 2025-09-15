<?php

function loadEnv($path) {

    if (!file_exists($path)) {

        return false;

    }

    $lines = file($path, FILE_IGNORE_NEW_LINES);

    foreach ($lines as $line) {
        if ($line === null) { continue; }
        $line = trim((string)$line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }

        if (strpos($line, '=') === false) {
            // Skip malformed lines (e.g., leftover text from multi-line values)
            continue;
        }

        $parts = explode('=', $line, 2);
        $name = trim($parts[0] ?? '');
        $value = trim($parts[1] ?? '');

        // Strip optional quotes
        if ((strlen($value) >= 2) && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
            $value = substr($value, 1, -1);
        }
        // Decode escaped newlines (\n)
        $value = str_replace('\\n', "\n", $value);

        if ($name === '') { continue; }

        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }

    return true;

}

function updateEnv($path, $changes) {
    if (!file_exists($path)) {
        return false;
    }
    $content = file_get_contents($path);
    $lines = preg_split("/(\r\n|\n|\r)/", $content);
    $map = [];
    foreach ($lines as $i => $line) {
        if ($line === '' || strpos(trim($line), '#') === 0) continue;
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $map[$parts[0]] = $i;
        }
    }
    foreach ($changes as $name => $value) {
        $pair = $name . '=' . $value;
        if (array_key_exists($name, $map)) {
            $lines[$map[$name]] = $pair;
        } else {
            $lines[] = $pair;
        }
    }
    $newContent = implode(PHP_EOL, $lines);
    if (substr($newContent, -1) !== "\n") {
        $newContent .= PHP_EOL;
    }
    $ok = file_put_contents($path, $newContent) !== false;
    if ($ok) {
        // Reload env for current request
        loadEnv($path);
    }
    return $ok;
}

function envEnabled($key, $default = false) {
    $v = getenv($key);
    if ($v === false) return $default;
    $v = strtolower((string)$v);
    return in_array($v, ['1','true','yes','on'], true);
}

function currency_symbol() {
    $sym = getenv('CURRENCY_SYMBOL');
    if ($sym === false || $sym === '') {
        // Default to dollar if not set
        return '$';
    }
    return $sym;
}

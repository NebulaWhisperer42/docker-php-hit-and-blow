<?php
session_start();

// Game Configuration
define('DIGIT_LENGTH', 4);

/**
 * Generate a random 4-digit secret number with unique digits
 */
function generateSecretNumber(int $length = DIGIT_LENGTH): string {
    $digits = range(0, 9);
    shuffle($digits);
    return implode('', array_slice($digits, 0, $length));
}

/**
 * Evaluate a user's guess against the secret number
 */
function evaluateGuess(string $secret, string $guess): array {
    $hits = 0;
    $blows = 0;
    $length = strlen($secret);

    for ($i = 0; $i < $length; $i++) {
        if ($guess[$i] === $secret[$i]) {
            $hits++;
        } elseif (strpos($secret, $guess[$i]) !== false) {
            $blows++;
        }
    }

    return ['hits' => $hits, 'blows' => $blows];
}

/**
 * Validate the user's input
 */
function validateInput(string $input, int $length = DIGIT_LENGTH): ?string {
    if (!preg_match('/^\d{' . $length . '}$/', $input)) {
        return "Please enter exactly {$length} numeric digits.";
    }
    if (count(array_unique(str_split($input))) !== $length) {
        return "All {$length} digits must be unique (no duplicates).";
    }
    return null;
}

// Initialize or Reset Game
if (!isset($_SESSION['secret']) || isset($_POST['reset'])) {
    $_SESSION['secret'] = generateSecretNumber();
    $_SESSION['history'] = [];
    $_SESSION['solved'] = false;
}

$error = null;

// Process Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guess']) && !$_SESSION['solved']) {
    $guess = trim($_POST['guess']);
    $error = validateInput($guess);

    if ($error === null) {
        $result = evaluateGuess($_SESSION['secret'], $guess);
        $_SESSION['history'][] = [
            'attempt' => count($_SESSION['history']) + 1,
            'guess'   => $guess,
            'hits'    => $result['hits'],
            'blows'   => $result['blows'],
        ];

        if ($result['hits'] === DIGIT_LENGTH) {
            $_SESSION['solved'] = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hit &amp; Blow (PHP)</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; max-width: 520px; margin: 40px auto; padding: 0 16px; color: #222; }
        h1 { border-bottom: 2px solid #333; padding-bottom: 8px; }
        .card { background: #f8f9fa; border: 1px solid #ddd; border-radius: 8px; padding: 16px; margin-bottom: 20px; }
        .row { display: flex; gap: 8px; }
        input[type="text"] { flex: 1; padding: 10px; font-size: 1.1rem; letter-spacing: 4px; text-align: center; }
        button { padding: 10px 18px; font-size: 1rem; cursor: pointer; border: none; border-radius: 4px; background: #0066cc; color: #fff; }
        button.reset { background: #6c757d; }
        .error { color: #b00020; margin-top: 8px; font-weight: 500; }
        .success { color: #1b5e20; background: #e8f5e9; padding: 12px; border-radius: 6px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border-bottom: 1px solid #ddd; padding: 10px; text-align: center; }
        th { background: #eee; }
    </style>
</head>
<body>

    <h1>Hit &amp; Blow</h1>
    <p>Guess the <strong><?= DIGIT_LENGTH ?>-digit</strong> secret number. Each digit is unique (0–9).</p>

    <div class="card">
        <?php if ($_SESSION['solved']): ?>
            <div class="success">
                Congratulations! You cracked the code (<?= htmlspecialchars($_SESSION['secret']) ?>) in <?= count($_SESSION['history']) ?> attempts!
            </div>
            <form method="post" style="margin-top: 12px;">
                <button type="submit" name="reset" value="1">Play Again</button>
            </form>
        <?php else: ?>
            <form method="post">
                <div class="row">
                    <input type="text" name="guess" maxlength="<?= DIGIT_LENGTH ?>" placeholder="1234" autofocus required>
                    <button type="submit">Guess</button>
                    <button type="submit" name="reset" value="1" class="reset" formnovalidate>Reset</button>
                </div>
                <?php if ($error): ?>
                    <div class="error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!empty($_SESSION['history'])): ?>
        <h2>History</h2>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Guess</th>
                    <th>Hit</th>
                    <th>Blow</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_reverse($_SESSION['history']) as $item): ?>
                    <tr>
                        <td><?= $item['attempt'] ?></td>
                        <td><strong><?= htmlspecialchars($item['guess']) ?></strong></td>
                        <td><?= $item['hits'] ?></td>
                        <td><?= $item['blows'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</body>
</html>

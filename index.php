<?php
session_start();

// 新しいゲームの開始、またはリセットボタンが押された時の処理
if (!isset($_SESSION['answer']) || isset($_POST['reset'])) {$digits = range(0, 9);
    shuffle($digits);
    $_SESSION['answer'] = implode('', array_slice($digits, 0, 3));
    $_SESSION['history'] = [];$_SESSION['won'] = false;
}

$message = '';

// 予想された数字の判定
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guess']) && !$_SESSION['won']) {
    $guess = trim($_POST['guess']);
    
    if (!preg_match('/^\d{3}$/',$guess) || count(array_unique(str_split($guess))) !== 3) {$message = '重複しない3桁の数字を入力してください（例: 123）';
    } else {
        $answer = $_SESSION['answer'];$hit = 0;
        $blow = 0;

        for ($i = 0; $i < 3; $i++) {
            if ($guess[$i] ===$answer[$i]) {$hit++;
            } elseif (strpos($answer,$guess[$i]) !== false) {$blow++;
            }
        }

        $_SESSION['history'][] = [
            'guess' => $guess,
            'hit' => $hit,
            'blow' => $blow
        ];

        if ($hit === 3) {$_SESSION['won'] = true;
            $message = "おめでとうございます！正解です！答えは {$answer} でした。";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>Hit and Blow (PHP Docker)</title>
    <style>
        body { font-family: sans-serif; max-width: 500px; margin: 40px auto; padding: 20px; text-align: center; }
        input[type="text"] { font-size: 20px; padding: 8px; width: 120px; text-align: center; letter-spacing: 5px; }
        button { font-size: 16px; padding: 10px 20px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; }
        .msg { color: #d9534f; font-weight: bold; margin: 15px 0; }
        .won { color: #28a745; font-weight: bold; margin: 15px 0; font-size: 18px; }
    </style>
</head>
<body>
    <h1>Hit and Blow（3桁の数字当て）</h1>
    <p>重複しない3桁の数字（0〜9）を当ててください</p>

    <?php if ($message): ?>
        <div class="<?= $_SESSION['won'] ? 'won' : 'msg' ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (!$_SESSION['won']): ?>
        <form method="post">
            <input type="text" name="guess" maxlength="3" required autofocus placeholder="123">
            <button type="submit">予想する</button>
        </form>
    <?php endif; ?>

    <form method="post" style="margin-top: 10px;">
        <button type="submit" name="reset">最初からやり直す（リセット）</button>
    </

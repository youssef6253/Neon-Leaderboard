<?php
session_start();
$games = ['Void Striker', 'Snake'];

$db = new PDO('sqlite:' . __DIR__ . '/scores.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE IF NOT EXISTS scores (
    id INTEGER PRIMARY KEY, player TEXT, game TEXT, score INTEGER,
    created TEXT DEFAULT CURRENT_TIMESTAMP)');

$_SESSION['token'] ??= bin2hex(random_bytes(16));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $player = trim((string)($_POST['player'] ?? ''));
    $game   = (string)($_POST['game'] ?? '');
    $score  = filter_var($_POST['score'] ?? '', FILTER_VALIDATE_INT,
              ['options' => ['min_range' => 0, 'max_range' => 1000000000]]);

    if (!hash_equals($_SESSION['token'], (string)($_POST['token'] ?? ''))) {
        $error = 'Session expired, try again.';
    } elseif (!preg_match('/^.{1,20}$/u', $player) || !in_array($game, $games, true) || $score === false) {
        $error = 'Enter a name (1-20 characters) and a valid score.';
    } else {
        $db->prepare('INSERT INTO scores (player, game, score) VALUES (?, ?, ?)')
           ->execute([$player, $game, $score]);
        header('Location: ?game=' . urlencode($game));
        exit;
    }
}

$current = in_array($_GET['game'] ?? '', $games, true) ? $_GET['game'] : $games[0];
$stmt = $db->prepare('SELECT player, score, created FROM scores WHERE game = ? ORDER BY score DESC, id LIMIT 10');
$stmt->execute([$current]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Neon Leaderboard</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<main>
  <h1>NEON LEADERBOARD</h1>
  <nav>
    <?php foreach ($games as $g): ?>
      <a class="<?= $g === $current ? 'on' : '' ?>" href="?game=<?= urlencode($g) ?>"><?= e($g) ?></a>
    <?php endforeach ?>
  </nav>

  <form method="post">
    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <input type="hidden" name="game" value="<?= e($current) ?>">
    <input name="player" placeholder="Player name" maxlength="20" required>
    <input name="score" type="number" min="0" max="1000000000" placeholder="Score" required>
    <button>ADD SCORE</button>
  </form>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif ?>

  <table>
    <tr><th>#</th><th>Player</th><th>Score</th><th>Date</th></tr>
    <?php foreach ($rows as $i => $r): ?>
      <tr style="animation-delay: <?= $i * 0.08 ?>s">
        <td><?= ['🥇','🥈','🥉'][$i] ?? $i + 1 ?></td>
        <td><?= e($r['player']) ?></td>
        <td><?= number_format((int)$r['score']) ?></td>
        <td><?= e(substr($r['created'], 0, 10)) ?></td>
      </tr>
    <?php endforeach ?>
  </table>
  <?php if (!$rows): ?><p>No scores yet. Be the first!</p><?php endif ?>
</main>
</body>
</html>

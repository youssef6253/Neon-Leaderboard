# 🏆 Neon Leaderboard

A neon arcade high-score board built with PHP and SQLite.

## Features
- Top 10 scores for each game
- Animated neon interface
- Prepared statements, output escaping and CSRF protection

## Run
Requires PHP 8 with the `pdo_sqlite` extension.

```bash
php -S localhost:8000
```

Then open http://localhost:8000

> For local use. On a public server, move `scores.db` outside the web root.

<?php
// ============================================================
//  GitHub Profile Analyzer — Application Configuration
// ============================================================

// ----------------------------------------------------------
//  GitHub API
// ----------------------------------------------------------
// Optionally add your GitHub Personal Access Token here.
// Without a token: 60 req/hr  |  With token: 5,000 req/hr
// Create one at: https://github.com/settings/tokens
define('GITHUB_TOKEN', '');   // <-- paste your token here (or leave blank for 60 req/hr)
define('GITHUB_API_BASE', 'https://api.github.com');

// ----------------------------------------------------------
//  MySQL Database
// ----------------------------------------------------------
define('DB_HOST',   'localhost');
define('DB_PORT',   '3306');
define('DB_NAME',   'github_analyzer');
define('DB_USER',   'root');
define('DB_PASS',   '');
define('DB_CHARSET','utf8mb4');

// ----------------------------------------------------------
//  Cache
// ----------------------------------------------------------
define('CACHE_DIR', __DIR__ . '/../cache/');
define('CACHE_TTL', 900);   // seconds — 15 minutes

// ----------------------------------------------------------
//  App
// ----------------------------------------------------------
define('APP_NAME',    'GitAnalyzer');
define('APP_VERSION', '1.0.0');
define('BASE_URL',    'http://localhost/php');   // Laragon web root
define('REPOS_PER_PAGE', 10);

// ----------------------------------------------------------
//  Error reporting (set to 0 in production)
// ----------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', 1);

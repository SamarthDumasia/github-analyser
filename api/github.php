<?php
// ============================================================
//  GitHub REST API Wrapper
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/cache.php';

class GitHubAPI {
    private Cache  $cache;
    private string $token;
    private string $base;

    public function __construct() {
        $this->cache = new Cache();
        $this->token = GITHUB_TOKEN;
        $this->base  = GITHUB_API_BASE;
    }

    // --------------------------------------------------------
    //  Internal cURL request with caching
    // --------------------------------------------------------
    private function request(string $endpoint, bool $skipCache = false): array {
        $url       = $this->base . $endpoint;
        $cacheKey  = $url;

        if (!$skipCache) {
            $cached = $this->cache->get($cacheKey);
            if ($cached !== null) {
                return ['data' => $cached, 'error' => null, 'cached' => true];
            }
        }

        $ch = curl_init($url);
        $headers = [
            'User-Agent: GitAnalyzer-App',
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if ($this->token !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body    = curl_exec($ch);
        $httpCode= curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error   = curl_error($ch);
        curl_close($ch);

        if ($body === false || $error) {
            return ['data' => null, 'error' => 'cURL error: ' . $error, 'cached' => false];
        }

        $decoded = json_decode($body, true);

        if ($httpCode === 404) {
            return ['data' => null, 'error' => 'Not found (404)', 'cached' => false];
        }
        if ($httpCode === 403) {
            return ['data' => null, 'error' => 'API rate limit exceeded. Please add a GitHub token.', 'cached' => false];
        }
        if ($httpCode !== 200) {
            $msg = $decoded['message'] ?? "HTTP $httpCode";
            return ['data' => null, 'error' => $msg, 'cached' => false];
        }

        $this->cache->set($cacheKey, $decoded);
        return ['data' => $decoded, 'error' => null, 'cached' => false];
    }

    // --------------------------------------------------------
    //  Public Methods
    // --------------------------------------------------------

    /** Get user profile */
    public function getUser(string $username): array {
        return $this->request("/users/$username");
    }

    /** Get user's public repositories (all pages, max 500) */
    public function getRepos(string $username, int $perPage = 100, int $page = 1): array {
        return $this->request("/users/$username/repos?per_page=$perPage&page=$page&sort=updated");
    }

    /** Get a single repository */
    public function getRepo(string $owner, string $repo): array {
        return $this->request("/repos/$owner/$repo");
    }

    /** Get repo contributors */
    public function getContributors(string $owner, string $repo, int $perPage = 20): array {
        return $this->request("/repos/$owner/$repo/contributors?per_page=$perPage");
    }

    /** Get repo languages */
    public function getLanguages(string $owner, string $repo): array {
        return $this->request("/repos/$owner/$repo/languages");
    }

    /** Get repo commits (recent) */
    public function getCommits(string $owner, string $repo, int $perPage = 10): array {
        return $this->request("/repos/$owner/$repo/commits?per_page=$perPage");
    }

    /** Get user public events */
    public function getEvents(string $username, int $perPage = 30): array {
        return $this->request("/users/$username/events/public?per_page=$perPage", true);
    }

    /** Get user starred repos (for star count aggregation) */
    public function getStarred(string $username, int $perPage = 100): array {
        return $this->request("/users/$username/starred?per_page=$perPage");
    }

    /** Aggregate language bytes across all repos */
    public function aggregateLanguages(string $username): array {
        $reposResult = $this->getRepos($username);
        if ($reposResult['error'] || empty($reposResult['data'])) return [];

        $langs = [];
        foreach (array_slice($reposResult['data'], 0, 20) as $repo) {
            if (!empty($repo['language'])) {
                $langs[$repo['language']] = ($langs[$repo['language']] ?? 0) + 1;
        }
        }
        arsort($langs);
        return $langs;
    }

    /** Get weekly commit activity for a repo */
    public function getWeeklyActivity(string $owner, string $repo): array {
        return $this->request("/repos/$owner/$repo/stats/commit_activity");
    }

    /** Search GitHub users (autocomplete) */
    public function searchUsers(string $query, int $perPage = 8): array {
        $q = urlencode($query);
        return $this->request("/search/users?q=$q&per_page=$perPage");
    }
}

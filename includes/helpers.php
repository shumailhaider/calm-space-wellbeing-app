<?php
/**
 * Small shared helper functions used by every page (logic tier).
 */

declare(strict_types=1);

/**
 * Escape text for safe output in HTML (prevents XSS).
 * Every piece of database or user content is printed through e().
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an absolute link inside the app, e.g. url('activity.php?id=3').
 * Using BASE_URL means links work the same from /COM6011/ and /COM6011/admin/.
 */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/**
 * Link to a CSS/JS/image file with a version number taken from the file's
 * modified time, so browsers fetch the new copy after every upload.
 */
function asset(string $path): string
{
    $file = __DIR__ . '/../assets/' . $path;
    $version = is_file($file) ? filemtime($file) : 0;
    return url('assets/' . $path) . '?v=' . $version;
}

/**
 * Read a positive whole number from the query string (?id=5), or null.
 * filter_input rejects anything that is not a clean integer, e.g. "5abc".
 */
function query_int(string $name): ?int
{
    $value = filter_input(INPUT_GET, $name, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return ($value === false || $value === null) ? null : $value;
}

/** Read a trimmed string from the query string, limited in length. */
function query_string(string $name, int $maxLength = 100): string
{
    $value = $_GET[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
}

/**
 * Turn a YouTube link into a privacy-friendly embed URL, or null if it is
 * not a recognised YouTube link. Only the 11-character video ID is kept,
 * so nothing else from the stored URL can reach the page.
 */
function youtube_embed_url(?string $url): ?string
{
    if ($url === null || $url === '') {
        return null;
    }
    $pattern = '~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~';
    if (preg_match($pattern, $url, $matches) !== 1) {
        return null;
    }
    return 'https://www.youtube-nocookie.com/embed/' . $matches[1];
}

/** A stable colour (hue 0-359) for a category, used for its accent colour. */
function category_hue(int $categoryId): int
{
    return (150 + $categoryId * 47) % 360;
}

/** Show a full error page (404, 403...) inside the normal layout, then stop. */
function error_page(int $status, string $title, string $message): never
{
    http_response_code($status);
    $pageTitle = $title;
    $activeNav = '';
    require __DIR__ . '/header.php';
    echo '<section class="panel empty-state"><h1>' . e($title) . '</h1><p>' . e($message) . '</p>'
       . '<p><a class="btn" href="' . e(url('activities.php')) . '">Browse activities</a></p></section>';
    require __DIR__ . '/footer.php';
    exit;
}

/** Show the app's "not found" page and stop. */
function not_found(string $message = 'Sorry, we could not find that page.'): never
{
    error_page(404, 'Not found', $message);
}

/** Send the browser to another page in the app, e.g. redirect('diary.php'). */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

// --- Flash messages ----------------------------------------------------------
// A message stored in the session that is shown once on the NEXT page,
// e.g. "You are now logged in" after a redirect.

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// --- Form input --------------------------------------------------------------

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** A trimmed string from a submitted form field, limited in length. */
function post_string(string $name, int $maxLength = 255): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
}

/** True if $value is a real calendar date in YYYY-MM-DD format. */
function is_valid_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

/**
 * Accept a "next page" value only if it is a page inside this app,
 * e.g. "activity.php?id=3". Blocks links to other sites (open redirects).
 */
function safe_next(string $next): ?string
{
    return preg_match('~^[a-z0-9_\-/]+\.php(\?[A-Za-z0-9_=&%\-]*)?$~', $next) === 1
        && !str_contains($next, '//')
        ? $next
        : null;
}

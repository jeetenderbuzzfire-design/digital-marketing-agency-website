<?php
/**
 * BusinessDoctor — discovery headers and Markdown content negotiation for AI agents.
 * Call from the page header, before any output.
 */

declare(strict_types=1);

function serveAgentRepresentations(string $canonicalUrl): void
{
    if (headers_sent()) {
        return;
    }
    $path = rtrim((string) parse_url($canonicalUrl, PHP_URL_PATH), '/');

    $files = [
        '' => 'llms.txt',
        '/about' => 'md/about.md',
        '/contact' => 'md/contact.md',
        '/blog' => 'md/insights.md',
        '/case-studies' => 'md/case-studies.md',
        '/service/digital-marketing-company-in-india' => 'md/services.md',
    ];
    $file = $files[$path] ?? null;
    if ($file === null && preg_match('#^/(blog|service)/([a-zA-Z0-9_-]+)$#', $path, $m)) {
        $file = 'md/' . ($m[1] === 'blog' ? 'insights' : 'services') . '/' . $m[2] . '.md';
    }
    $file = $file !== null && is_file(ROOT_PATH . '/' . $file) ? $file : null;

    if ($path === '') {
        header('Link: </llms.txt>; rel="describedby"; type="text/plain", </.well-known/mcp/server-card.json>; rel="service-desc"; type="application/json"', false);
    }
    if ($file === null) {
        return;
    }
    header('Vary: Accept', false);
    header('Link: <' . ($path === '' ? '/llms.txt' : $path . '.md') . '>; rel="alternate"; type="text/markdown"', false);

    // Browsers never list text/markdown in Accept, so normal visitors always get HTML
    if (preg_match('#text/markdown(?!\s*;\s*q=0(\.0*)?\s*(,|$))#i', $_SERVER['HTTP_ACCEPT'] ?? '')) {
        $content = (string) file_get_contents(ROOT_PATH . '/' . $file);
        header('Content-Type: text/markdown; charset=UTF-8');
        header('X-Markdown-Tokens: ' . (int) ceil(strlen($content) / 4));
        echo $content;
        exit;
    }
}

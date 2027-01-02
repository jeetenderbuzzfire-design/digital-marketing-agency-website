<?php
/**
 * BusinessDoctor — read-only MCP server (Streamable HTTP, stateless JSON-RPC).
 * Exposes only information already public on the website.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, Mcp-Protocol-Version, Mcp-Session-Id');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($method !== 'POST') {
    http_response_code(405);
    header('Allow: POST, OPTIONS');
    exit;
}

function mcpReply(mixed $id, string $key, mixed $value): never
{
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['jsonrpc' => '2.0', 'id' => $id, $key => $value], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$request = json_decode((string) file_get_contents('php://input', false, null, 0, 65536), true);
if (!is_array($request) || !isset($request['method'])) {
    mcpReply(null, 'error', ['code' => -32700, 'message' => 'Parse error']);
}
if (!array_key_exists('id', $request)) {
    http_response_code(202); // notification: nothing to answer
    exit;
}

$id = $request['id'];
$params = is_array($request['params'] ?? null) ? $request['params'] : [];
$site = 'https://jeet.businesdoctor.com';
$noInput = ['type' => 'object', 'properties' => new stdClass()];
$tools = [
    'list_services' => 'List the digital marketing and technology services BusinessDoctor offers, with page links.',
    'get_contact_details' => 'Get BusinessDoctor phone, email, address and contact page.',
    'list_blog_posts' => 'List published BusinessDoctor blog articles with links.',
];

switch ($request['method']) {
    case 'initialize':
        $version = (string) ($params['protocolVersion'] ?? '');
        mcpReply($id, 'result', [
            'protocolVersion' => in_array($version, ['2024-11-05', '2025-03-26', '2025-06-18'], true) ? $version : '2025-06-18',
            'capabilities' => ['tools' => new stdClass()],
            'serverInfo' => ['name' => 'businessdoctor', 'version' => '1.0.0'],
        ]);

    case 'ping':
        mcpReply($id, 'result', new stdClass());

    case 'tools/list':
        $list = [];
        foreach ($tools as $name => $description) {
            $list[] = ['name' => $name, 'description' => $description, 'inputSchema' => $noInput, 'annotations' => ['readOnlyHint' => true]];
        }
        mcpReply($id, 'result', ['tools' => $list]);

    case 'tools/call':
        $name = $params['name'] ?? '';
        if (!is_string($name) || !isset($tools[$name])) {
            mcpReply($id, 'error', ['code' => -32602, 'message' => 'Unknown tool']);
        }
        $data = [];
        try {
            if ($name === 'list_services') {
                foreach (getPracticeAreas() as $slug => $practice) {
                    $data[] = ['name' => $practice['name'], 'summary' => $practice['summary'], 'url' => $site . '/service/' . getServicePageName((string) $slug)];
                }
            } elseif ($name === 'get_contact_details') {
                $data = ['company' => APP_NAME, 'phone' => APP_PHONE, 'email' => APP_EMAIL, 'address' => APP_HEADQUARTERS, 'contact_page' => $site . '/contact'];
            } else {
                $rows = Database::getConnection()->query("SELECT slug, title FROM insights WHERE status = 'published' AND is_deleted = 0 ORDER BY published_at DESC LIMIT 20")->fetchAll();
                foreach ($rows as $row) {
                    $data[] = ['title' => $row['title'], 'url' => $site . '/blog/' . rawurlencode($row['slug'])];
                }
            }
        } catch (Throwable $e) {
            error_log('[MCP] ' . $e->getMessage());
            mcpReply($id, 'result', ['content' => [['type' => 'text', 'text' => 'Information is temporarily unavailable.']], 'isError' => true]);
        }
        mcpReply($id, 'result', ['content' => [['type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]]]);

    default:
        mcpReply($id, 'error', ['code' => -32601, 'message' => 'Method not found']);
}

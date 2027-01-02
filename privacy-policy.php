<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$bodyPage = 'privacy-policy';
$legalTitle = 'Privacy Policy';
$legalSections = [
    'Information you give us' => [
        'When you use an enquiry, consultation or contact form we receive what you type into it, such as your name, email address, phone number, organisation and message, together with the page you sent it from.',
        'When you subscribe to the newsletter we store your email address, the page you subscribed from and your IP address.',
    ],
    'How we use it' => [
        'We use this information to reply to your enquiry, prepare proposals, send the newsletter you asked for and protect the website against spam and abuse. We do not sell it.',
    ],
    'Cookies and third parties' => [
        'The website uses a session cookie to keep forms secure. Our hosting provider processes requests to serve the site, and fonts are loaded from Google Fonts, which receives your IP address when your browser requests them.',
    ],
    'Your choices' => [
        'You can ask us to show, correct or delete the information you sent us, or to stop the newsletter, by writing to the email address below.',
    ],
];
require __DIR__ . '/includes/partials/legal-page.php';

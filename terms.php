<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$bodyPage = 'terms';
$legalTitle = 'Terms of Use';
$legalSections = [
    'Using this website' => [
        'The content on this website is general information about our services. Please do not misuse the site, attempt to access restricted areas or send unlawful or automated spam through its forms.',
    ],
    'Enquiries and engagements' => [
        'Sending a form or requesting a consultation does not create a contract. The scope, fees and terms of any project are those agreed in writing between you and us.',
    ],
    'Content and links' => [
        'Text, graphics and branding on this website belong to us or their respective owners and may not be republished without permission. We are not responsible for the content of external websites we link to.',
    ],
    'Changes' => [
        'We may update the website and these terms. The version published on this page applies.',
    ],
];
require __DIR__ . '/includes/partials/legal-page.php';

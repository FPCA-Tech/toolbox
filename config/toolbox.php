<?php

return [
    'version' => '2.2.0',

    'public_tools' => [
        'docs' => [
            'name' => 'Tech Documentation',
            'route' => 'docs.index',
            'path' => '/docs',
            'desc' => 'Browse step-by-step guides, booth setup manuals, and equipment reference documentation for the tech team.',
            'badge' => 'Public Docs',
            'cta' => 'Browse Docs',
            'target' => '_self',
            'icon' => '📚',
        ],
        'logbook' => [
            'name' => 'Tech Team Logbook',
            'route' => 'logbook.index',
            'path' => '/logbook',
            'desc' => 'Submit service and rehearsal notes, review recent entries, or check active tech issues.',
            'badge' => 'No Login Required',
            'cta' => 'Open Logbook',
            'secondary_route' => 'logbook.history',
            'secondary_label' => 'Browse History',
            'access_note' => 'Need the PIN to access the logbook? Reach out to the Tech Director, click the link on the workspace, or scan the appropriate QR code.',
            'target' => '_self',
            'icon' => '📋',
        ],
        'recent-worship-services' => [
            'name' => 'Recent Worship Services',
            'route' => 'embed.worship-services',
            'path' => '/embed/recent-worship-services',
            'desc' => 'Browse and filter recent and upcoming worship service videos by preacher or worship style. Publicly shareable.',
            'badge' => 'Publicly Shareable',
            'cta' => 'Open Gallery',
            'copyable' => true,
            'info_note' => [
                'label' => 'Website Embed:',
                'text' => 'This link is what is embedded on the',
                'link_label' => 'FPCA Recent Services page',
                'link_url' => 'https://fpcallentown.org/recent-services',
            ],
            'target' => '_blank',
            'icon' => '⛪',
        ],
    ],

    'tools' => [
        'recent-worship-services' => [
            'name' => 'Recent Worship Services',
            'route' => 'embed.worship-services',
            'path' => '/embed/recent-worship-services',
            'desc' => 'View the embed page for recent worship services. This page is publicly shareable.',
            'target' => '_blank',
            'icon' => '⛪',
        ],
        'links' => [
            'name' => 'Link Redirect Manager',
            'route' => 'admin.links.index',
            'path' => '/tools/links',
            'desc' => 'Schedule redirect links for things like Youtube Embeds, recurring newsletter links, etc.',
            'target' => '_self',
            'icon' => '🔗',
        ],
        'logbook' => [
            'name' => 'Tech Team Logbook',
            'route' => 'admin.logbook.index',
            'path' => '/tools/logbook',
            'desc' => 'Review service & rehearsal notes from volunteers and track flagged tech issues.',
            'target' => '_self',
            'icon' => '📋',
        ],
        'docs' => [
            'name' => 'Documentation Manager',
            'route' => 'admin.docs.index',
            'path' => '/tools/docs',
            'desc' => 'Create and organize public documentation pages with Markdown, nested hierarchy, custom slugs, and photos.',
            'target' => '_self',
            'icon' => '📚',
        ],
    ],

    'docs' => [
        'max_image_size_kb' => (int) env('DOCS_MAX_IMAGE_SIZE_KB', 8192),
        'allowed_image_mimes' => ['jpeg', 'jpg', 'png', 'gif', 'webp'],
    ],

    'redirect' => [
        'fallback_url' => env('REDIRECT_FALLBACK_URL', 'https://fpcallentown.org/'),
        'retention_days' => (int) env('REDIRECT_RETENTION_DAYS', 14),
        'allowed_slugs' => [
            'livestream' => 'English Livestream',
            'arabic-livestream' => 'Arabic Livestream',
        ],
        'livestream_slugs' => [
            'livestream',
            'arabic-livestream',
        ],
    ],

    'youtube' => [
        'api_key' => env('YT_API_KEY', ''),
        'playlist_id' => env('YT_PLAYLIST', ''),
        'cache_time' => (int) env('CACHE_TIME', 3600),
        'http_timeout' => 15,
    ],

    'logbook' => [
        'notify_email' => env('LOGBOOK_NOTIFY_EMAIL', ''),
        'access_code' => trim((string) env('LOGBOOK_ACCESS_CODE', '')),
        'access_cookie_days' => max(1, (int) env('LOGBOOK_ACCESS_COOKIE_DAYS', 180)),
        'min_submit_seconds' => max(0, (int) env('LOGBOOK_MIN_SUBMIT_SECONDS', 3)),
        'max_note_urls' => max(0, (int) env('LOGBOOK_MAX_NOTE_URLS', 2)),

        'services' => [
            'fellowship_hall' => [
                'label' => 'Fellowship Hall',
                'short_label' => 'Fellowship Hall',
                'description' => 'Contemporary Service & Rehearsal',
                'badge_classes' => 'bg-blue-50 text-blue-700 border-blue-200',
                'posts' => [
                    'audio' => 'Audio',
                    'lighting' => 'Lighting',
                    'slides' => 'Slides',
                    'livestream' => 'Livestream',
                    'general' => 'General / Overall Worship',
                ],
            ],
            'sanctuary' => [
                'label' => 'Sanctuary',
                'short_label' => 'Sanctuary',
                'description' => 'Traditional Service',
                'badge_classes' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'posts' => [
                    'audio' => 'Audio',
                    'slides' => 'Slides',
                    'livestream' => 'Livestream',
                    'general' => 'General / Overall Worship',
                ],
            ],
            'chapel' => [
                'label' => 'Chapel',
                'short_label' => 'Chapel',
                'description' => 'Arabic, Chin/Burmese & Small Services',
                'badge_classes' => 'bg-teal-50 text-teal-700 border-teal-200',
                'posts' => [
                    'audio' => 'Audio',
                    'livestream' => 'Livestream',
                    'general' => 'General / Overall Worship',
                ],
            ],
        ],

        'service_aliases' => [
            'fellowship_sunday' => 'fellowship_hall',
            'fellowship_thursday' => 'fellowship_hall',
            'sanctuary_sunday' => 'sanctuary',
        ],

        'service_groups' => [
            'fellowship_hall' => ['fellowship_hall', 'fellowship_sunday', 'fellowship_thursday'],
            'sanctuary' => ['sanctuary', 'sanctuary_sunday'],
        ],

        'posts' => [
            'audio' => 'Audio',
            'lighting' => 'Lighting',
            'slides' => 'Slides',
            'livestream' => 'Livestream',
            'general' => 'General / Overall Worship',
        ],

        'severities' => [
            'low' => 'Low',
            'normal' => 'Normal',
            'urgent' => 'Urgent',
        ],

        'severity_badges' => [
            'urgent' => 'bg-red-100 text-red-800',
            'low' => 'bg-slate-100 text-slate-600',
            'normal' => 'bg-orange-50 text-orange-700',
        ],

        'issue_statuses' => [
            'open' => 'Open',
            'in_progress' => 'In Progress',
            'resolved' => 'Resolved',
            'dismissed' => 'Dismissed',
        ],

        'status_badges' => [
            'open' => 'bg-amber-100 text-amber-800',
            'in_progress' => 'bg-blue-100 text-blue-800',
            'resolved' => 'bg-emerald-100 text-emerald-800',
            'dismissed' => 'bg-slate-200 text-slate-600',
        ],

        'outcomes' => [
            'good' => [
                'label' => '👍 Went Well',
                'plain_label' => 'Went Well',
                'badge_classes' => 'bg-emerald-100 text-emerald-800',
                'text_class' => 'text-emerald-600',
            ],
            'bad' => [
                'label' => '⚠️ Had Issues',
                'plain_label' => 'Had Issues',
                'badge_classes' => 'bg-rose-100 text-rose-800',
                'text_class' => 'text-rose-600',
            ],
        ],
    ],
];

<?php

return [
    'timeout_seconds' => 6,
    'connect_timeout_seconds' => 3,
    'media_download_timeout_seconds' => 120,
    'headers' => [
        'default' => [
            'Accept' => 'application/json',
            'User-Agent' => 'SingIT/1.0',
        ],
        'lrclib' => [
            'Accept' => 'application/json',
            'User-Agent' => 'SingIT/1.0',
        ],
        'musicbrainz' => [
            'Accept' => 'application/json',
            'User-Agent' => 'SingIT/1.0',
        ],
    ],
    'api_keys' => [
        'DISCOGS_TOKEN' => '',
        'GENIUS_TOKEN' => '',
        'JAMENDO_CLIENT_ID' => '',
    ],
    'download_hosts' => [
        'saavncdn.com',
        'jiosaavn.com',
        'itunes.apple.com',
        'mzstatic.com',
        'deezer.com',
        'cdns-images.dzcdn.net',
        'images.genius.com',
        'theaudiodb.com',
        'jamendo.com',
        'audius.co',
        'googlevideo.com',
        'kavin.rocks',
        'projectsegfau.lt',
        'syncpundit.io',
    ],
    'preview_audio_hosts' => [
        'itunes.apple.com',
        'mzstatic.com',
        'deezer.com',
        'dzcdn.net',
    ],
    'licensed_audio_hosts' => [
        'jamendo' => ['jamendo.com'],
        'audius' => ['audius.co'],
    ],
    'providers' => [
        'jiosaavn' => [
            'base_url' => 'https://saavnx.vercel.app/api',
            'base_urls' => [
                'https://saavnx.vercel.app/api',
                'https://streambox.api.susantswain.com/api',
                'https://saavn.sumit.co/api',
            ],
            'endpoints' => [
                'search' => '/search/songs',
                'song' => '/songs/{id}',
                'lyrics' => '/songs/{id}/lyrics',
            ],
        ],
        'piped' => [
            'base_url' => 'https://pipedapi.kavin.rocks',
            'base_urls' => [
                'https://pipedapi.kavin.rocks',
                'https://pipedapi.in.projectsegfau.lt',
                'https://pipedapi.syncpundit.io',
            ],
            'endpoints' => [
                'search' => '/search',
                'streams' => '/streams/{id}',
            ],
        ],
        'itunes' => [
            'base_url' => 'https://itunes.apple.com',
            'endpoints' => [
                'search' => '/search',
            ],
        ],
        'deezer' => [
            'base_url' => 'https://api.deezer.com',
            'endpoints' => [
                'search' => '/search',
            ],
        ],
        'lrclib' => [
            'base_url' => 'https://lrclib.net/api',
            'endpoints' => [
                'get' => '/get',
                'search' => '/search',
            ],
        ],
        'lyrics_ovh' => [
            'base_url' => 'https://api.lyrics.ovh',
            'endpoints' => [
                'lyrics' => '/v1/{artist}/{title}',
            ],
        ],
        'musicbrainz' => [
            'base_url' => 'https://musicbrainz.org',
            'endpoints' => [
                'recording' => '/ws/2/recording/',
            ],
        ],
        'theaudiodb' => [
            'base_url' => 'https://www.theaudiodb.com/api/v1/json/123',
            'endpoints' => [
                'artist' => '/search.php',
            ],
        ],
        'genius' => [
            'base_url' => 'https://api.genius.com',
            'endpoints' => [
                'search' => '/search',
            ],
        ],
        'discogs' => [
            'base_url' => 'https://api.discogs.com',
            'endpoints' => [
                'search' => '/database/search',
            ],
        ],
        'audius' => [
            'base_url' => 'https://discoveryprovider.audius.co/v1',
            'endpoints' => [
                'search' => '/tracks/search',
                'track' => '/tracks/{id}',
                'stream' => '/tracks/{id}/stream',
            ],
        ],
        'jamendo' => [
            'base_url' => 'https://api.jamendo.com/v3.0',
            'endpoints' => [
                'tracks' => '/tracks/',
            ],
        ],
        'verome' => [
            'base_url' => '',
            'endpoints' => [
                'search' => '/api/search',
                'stream' => '/api/stream',
                'lyrics' => '/api/lyrics',
            ],
        ],
    ],
];
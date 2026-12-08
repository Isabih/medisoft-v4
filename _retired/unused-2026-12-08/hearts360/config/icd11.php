<?php
// WHO ICD-11 API settings (read from environment / .env).
//
// Free credentials: register at https://icd.who.int/icdapi  → create an API
// client → copy the Client ID and Client Secret into .env as ICD11_CLIENT_ID /
// ICD11_CLIENT_SECRET. The secret stays server-side; the browser never sees it.
//
// Offline option: run WHO's ICD-API Docker container locally and point
// ICD11_API_BASE at it (e.g. http://localhost:8382) with no credentials.
return [
    'api_base'        => getenv('ICD11_API_BASE') ?: 'https://id.who.int',
    'token_url'       => getenv('ICD11_TOKEN_URL') ?: 'https://icdaccessmanagement.who.int/connect/token',
    'client_id'       => getenv('ICD11_CLIENT_ID') ?: '',
    'client_secret'   => getenv('ICD11_CLIENT_SECRET') ?: '',
    'release'         => getenv('ICD11_RELEASE') ?: '2024-01',
    'language'        => getenv('ICD11_LANGUAGE') ?: 'en',
    // True when ICD11_API_BASE is explicitly set (e.g. a local container that
    // needs no OAuth token).
    'base_overridden' => (getenv('ICD11_API_BASE') !== false && getenv('ICD11_API_BASE') !== ''),
];

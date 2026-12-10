<?php
// Reads the database settings from environment variables set in Render.
// No passwords are stored in the repo.
return [
    'db_host'   => getenv('DB_HOST') ?: '127.0.0.1',
    'db_port'   => getenv('DB_PORT') ?: '3306',
    'db_name'   => getenv('DB_NAME') ?: '',
    'db_user'   => getenv('DB_USER') ?: '',
    'db_pass'   => getenv('DB_PASS') ?: '',
    // Cloud databases such as TiDB require an encrypted connection.
    'db_ssl_ca' => getenv('DB_SSL') === 'true' ? '/etc/ssl/certs/ca-certificates.crt' : null,
];

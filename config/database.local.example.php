<?php
// Salin menjadi database.local.php. Jangan commit file database.local.php.
// Ambil detail dari Supabase Dashboard > Connect > Session pooler.
return [
    'host' => 'GANTI_DENGAN_HOST_POOLER',
    'port' => 5432,
    'dbname' => 'postgres',
    'username' => 'postgres.GANTI_DENGAN_PROJECT_REF',
    'password' => 'GANTI_DENGAN_DATABASE_PASSWORD',
    'sslmode' => 'require',
    'sslrootcert' => '', // Opsional: path CA sertifikat untuk sslmode=verify-full.
    'emulate_prepares' => '0', // Session pooler: 0; Transaction pooler: 1.
];

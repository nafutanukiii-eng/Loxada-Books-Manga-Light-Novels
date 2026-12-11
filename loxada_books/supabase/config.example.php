<?php
/**
 * Loxada Books - Supabase connection settings.
 * Copy to supabase/config.php and fill in secrets on the server.
 * Never put a service_role key in browser code or commit it to Git.
 */
return [
    'url' => getenv('SUPABASE_URL') ?: 'https://khkckboclmjchsaoldev.supabase.co',
    'publishable_key' => getenv('SUPABASE_PUBLISHABLE_KEY') ?: 'sb_publishable_pAh_WpQyiBl3AUwWmvUoZg_u5tlY_9R',
    // Optional server-only secret. Keep this in environment variables, not source control.
    'service_role_key' => getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '',
];

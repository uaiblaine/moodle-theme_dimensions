# Take any token with a user id.
s/if \(!\$user \|\| !self::token_matches\(calendar_get_export_token\(\$user\), \$authtoken\)\) \{/if (!\$user) {/;

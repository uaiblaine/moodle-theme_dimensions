# Redirect a session whose password must be changed first.
s/if \(get_user_preferences\('auth_forcepasswordchange'\) &&/if (false \&\&/;

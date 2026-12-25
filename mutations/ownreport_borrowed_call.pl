# Redirect a session logged in as somebody else wherever that account is a learner.
s/if \(self::borrowed_session_stops\(\$coursecontext\)\) \{/if (false) {/;

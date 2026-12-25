# Redirect a session whose profile is not fully set up.
s/if \(user_not_fully_set_up\(\$USER, true\)\) \{/if (false) {/;

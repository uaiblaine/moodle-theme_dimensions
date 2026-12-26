# Redirect a session that has not agreed to the site policy.
s/if \(empty\(\$USER->policyagreed\) &&/if (false \&\&/;

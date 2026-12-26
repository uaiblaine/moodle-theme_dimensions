# Ask the guest account for the state of an account.
s/if \(isloggedin\(\) && !isguestuser\(\)\) \{(\n            require_login)/if (isloggedin()) {$1/;

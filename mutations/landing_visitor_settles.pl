# Ask a visitor for the state of an account.
s/if \(isloggedin\(\) && !isguestuser\(\)\) \{(\n            require_login)/if (!isguestuser()) {$1/;

# Drop the server URL from BigBlueButton's readable(): an adapter with no server is a provider again.
s/\n\s*&& trim\(config::get\('server_url'\)\) !== ''//;

# Drop the shared secret from BigBlueButton's readable(): an adapter with no secret is a provider again.
s/\n\s*&& trim\(config::get\('shared_secret'\)\) !== ''//;

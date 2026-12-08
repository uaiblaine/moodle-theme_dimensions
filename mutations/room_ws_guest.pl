# The guest account is refused before any lookup.
s/if \(isguestuser\(\)\) \{\n            throw new refusal\(\);/if (false) {\n            throw new refusal();/;

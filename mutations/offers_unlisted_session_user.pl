# Ask local_unlistedcourses about whoever is in session, whoever the scope is for.
s/if \(!\$unlisted \|\| \$guest \|\| \$viewerid !== \(int\) \$USER->id\) \{/if (!\$unlisted || \$guest) {/;

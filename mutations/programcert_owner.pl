# An allocation that is not the session user's is answered.
s/if \(\(int\) \$allocation->userid !== \(int\) \$USER->id \|\| !self::available\(\)\) \{/if (!self::available()) {/;

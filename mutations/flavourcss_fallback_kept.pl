# Every restore writes the fallback sheet on the shared disk again.
s/if \(\$muc \|\| !file_exists\(\$fallbacksheet\)\) \{/if (true) {/;

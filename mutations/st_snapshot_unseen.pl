# A snapshot holding a key its downloader could not see is downloaded.
s/if \(\$mapper->names_unseen\(\$key, \$kind\)\) \{/if (false) {/;

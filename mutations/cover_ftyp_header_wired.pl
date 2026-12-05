# The MP4 signature is four bytes at offset 4 again.
s/if \(self::is_ftyp_header\(\$header\)\) \{/if (substr(\$header, 4, 4) === 'ftyp') {/;

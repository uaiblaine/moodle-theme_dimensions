# Mint and spell a short address on a site whose router is not configured: the address
# becomes /r.php/p/<code>, longer than the page's own, and rows pile up for nothing.
s/if \(!self::routing_enabled\(\) \|\| !publicaccess::is_public\(\$courseid\)\) \{\n(\s*)return self::page\(/if (!publicaccess::is_public(\$courseid)) {\n${1}return self::page(/;

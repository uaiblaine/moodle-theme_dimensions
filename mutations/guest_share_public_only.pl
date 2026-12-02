# Mint the guest entry's short address for a course that is not public, which the handler refuses to every visitor.
s/if \(!self::routing_enabled\(\) \|\| !publicaccess::is_public\(\$courseid\)\) \{\n(\s*)return self::guest_page\(/if (!self::routing_enabled()) {\n${1}return self::guest_page(/;

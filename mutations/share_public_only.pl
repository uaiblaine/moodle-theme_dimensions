# Mint a short address for a course that is not public: the handler refuses it to every visitor it is shared with.
s/if \(!self::routing_enabled\(\) \|\| !publicaccess::is_public\(\$courseid\)\) \{\n(\s*)return self::page\(/if (!self::routing_enabled()) {\n${1}return self::page(/;

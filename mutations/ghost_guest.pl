# The earlier draft: exempt the guest account from the course ghost. The guest then reads an unlisted course on
# course/info.php and enrol/index.php, and follows its short code.
s/(public static function is_ghosted\(int \$courseid, \?string \$predicate = null\): bool \{\n        if \(!isloggedin\(\))\) \{/${1} || isguestuser()) {/;

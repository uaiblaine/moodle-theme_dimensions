# Ask the ghost of somebody who is not logged in too: the landing page and its files would then ghost a visitor off
# every course the predicate or core withholds from user id 0, a public course under forcelogin among them.
s/(public static function is_ghosted\(int \$courseid, \?string \$predicate = null\): bool \{\n)        if \(!isloggedin\(\)\) \{\n            return false;\n        \}\n/${1}/;

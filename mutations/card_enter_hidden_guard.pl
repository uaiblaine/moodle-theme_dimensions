# Let moodle/course:view alone open a course HIDDEN from students, by dropping the precondition
# core asks first. can_access_course() refuses a hidden course to anybody without
# moodle/course:viewhiddencourses BEFORE it ever reaches is_viewing(), so without this line the
# card hands a viewer a link into a course the course itself then refuses - and every other
# assertion about the card stays true, because the badge, the muting and the panel do not change.
# The rule is price::walks_in() since 2026100696 (the card's may_enter() and the price's "Free"
# decision share it).
s/        if \(!\$visible && !has_capability\('moodle\/course:viewhiddencourses', \$context\)\) \{\n            return false;\n        \}\n//;

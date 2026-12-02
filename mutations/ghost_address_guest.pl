# The earlier draft of may_ghost(): only an account other than the guest. The guest and a visitor core shows
# course/info.php to then read an unlisted course there, and a missing id answers them differently.
s/return isloggedin\(\) \|\| !self::login_answers\(\$script\);/return isloggedin() && !isguestuser();/;

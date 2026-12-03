# Ghost a visitor off a course address even where core sends them to the login page: somebody entitled is stranded.
s/return isloggedin\(\) \|\| !self::login_answers\(\$script\);/return true;/;

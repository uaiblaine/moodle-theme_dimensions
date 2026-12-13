# The hero's fold reads the session key as optional_param() does.
s/\$key = criteria::param\('sesskey'/\$key = optional_param('sesskey'/;

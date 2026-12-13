# The landing page reads the session key as optional_param() does: a list is an error page.
s/\$sesskey = criteria::param\('sesskey'/\$sesskey = optional_param('sesskey'/;

# Forget the site guest on index.php and info.php: require_login() sends the visitor to the login page when it is
# missing, but the ghost would answer them as the guest it cannot log them in as.
s/return !empty\(\$CFG->forcelogin\) && \(empty\(\$CFG->autologinguests\) \|\| empty\(\$CFG->siteguest\)\);/return !empty(\$CFG->forcelogin) && empty(\$CFG->autologinguests);/;

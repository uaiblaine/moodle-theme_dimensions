# Forget forcelogin: without it core shows the visitor course/info.php and the category page, but the ghost would
# leave them alone as if the login page answered.
s/return !empty\(\$CFG->forcelogin\) && \(empty\(\$CFG->autologinguests\) \|\| empty\(\$CFG->siteguest\)\);/return (empty(\$CFG->autologinguests) || empty(\$CFG->siteguest));/;

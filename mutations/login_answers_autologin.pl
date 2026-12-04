# Forget autologinguests: under forcelogin core logs the visitor in as the guest and shows them the page, but the
# ghost would leave them alone as if the login page answered.
s/return !empty\(\$CFG->forcelogin\) && \(empty\(\$CFG->autologinguests\) \|\| empty\(\$CFG->siteguest\)\);/return !empty(\$CFG->forcelogin);/;

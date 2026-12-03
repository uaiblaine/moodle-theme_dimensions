# Ask core's half as the visitor rather than as the guest require_login() will log them in as: under forcelogin
# accesslib refuses user id 0 every capability, so a listed course is ghosted for a visitor core would show it to.
s/return \(int\) \$CFG->siteguest;/return null;/;

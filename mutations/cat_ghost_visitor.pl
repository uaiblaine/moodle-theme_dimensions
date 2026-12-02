# Ghost a visitor over an unlisted category even where core sends them to the login page (forcelogin without
# autologinguests): somebody who would be admitted the moment they signed in is stranded on the ghost page instead.
s/if \(!isloggedin\(\) && self::login_answers\(self::SCRIPT_CATEGORY\)\) \{/if (false) {/;

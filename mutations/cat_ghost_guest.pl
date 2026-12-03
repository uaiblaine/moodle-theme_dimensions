# The earlier draft: exempt the guest and every visitor from the category ghost. The guest and a visitor core shows
# the page to then read an unlisted category's name, breadcrumb and description on /course/index.php.
s/if \(!isloggedin\(\) && self::login_answers\(self::SCRIPT_CATEGORY\)\) \{/if (!isloggedin() || isguestuser()) {/;

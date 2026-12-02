# Forward a visitor or the guest to the landing page of any model course: the forward then tells a model course from
# one without a model or from no course, to somebody the landing page refuses.
s/if \(\(!isloggedin\(\) \|\| isguestuser\(\)\) && !publicaccess::is_public\(\$courseid\)\) \{/if (false) {/;

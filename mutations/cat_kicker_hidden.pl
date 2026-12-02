# Name a hidden category in the landing page's kicker to a logged-in viewer core would not show it to.
s/if \(isloggedin\(\) && !\$category->is_uservisible\(\)\) \{/if (false) {/;

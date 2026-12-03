# A snapshot holding the branding of a category is downloaded without moodle/category:manage.
s/if \(!has_capability\('moodle\/category:manage', \$context \?: \\context_system::instance\(\)\)\) \{/if (false) {/;

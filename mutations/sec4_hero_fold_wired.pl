# Stop storing the posted fold on the category page: the form posts and nothing is kept.
s/if \(category_hero::keep_fold\(\$requestedfold\)\) \{/if (false) {/;

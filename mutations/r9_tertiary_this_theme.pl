# The theme check goes: a page Boost or Boost Union draws with drawers.php gets the style element in its head.
s/if \(!flavourchoice::drawn_by_this_theme\(\$page\)\) \{/if (false) {/;

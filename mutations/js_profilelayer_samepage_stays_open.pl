# Leave the layer open under what a same-page link opens: it holds the keyboard's focus behind it.
s/if \(event\.target\.closest\(SELECTORS\.SAMEPAGE\)\) \{/if (false) {/;

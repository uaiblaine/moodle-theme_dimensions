# Any stored entry is served, whatever its stamp: an edit on another node is never seen.
s/if \(is_array\(\$entry\) && \(\$entry\['stamp'\] \?\? null\) === \$stamp\['key'\]\) \{/if (is_array(\$entry)) {/;

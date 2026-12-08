# The range service answers the Guide's scope only while the site offers the Guide, as the page does: without it a
# posted `guide` reads scope::for_guide() with the setting off.
s/if \(\$params\['guide'\] && page::guide_offered\(\)\) \{/if (\$params['guide']) {/;

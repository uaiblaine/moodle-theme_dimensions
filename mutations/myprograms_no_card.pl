# A learner with no card in either list gets the theme's empty page instead of muprog's.
s/if \(!\$lists\['inprogress'\] && !\$lists\['completed'\]\) \{/if (false) {/;

# The export writes the real key of a cohort or category its user could not see.
s/if \(!\$this->hideunseen\) \{/if (true) {/;

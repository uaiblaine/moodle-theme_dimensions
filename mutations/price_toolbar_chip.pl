# The picked price facet draws no chip.
s/if \(\$this->criteria->price !== '' && isset\(self::PRICE_OPTIONS\[\$this->criteria->price\]\)\) \{/if (false) {/;

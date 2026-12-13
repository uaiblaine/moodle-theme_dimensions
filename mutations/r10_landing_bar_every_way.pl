# The earlier wrong draft: the bar reads the card's first way alone (its primary action), not every way it draws.
s/foreach \(\$exported->methods as \$drawn\) \{/foreach (array_slice(\$exported->methods, 0, 1) as \$drawn) {/;

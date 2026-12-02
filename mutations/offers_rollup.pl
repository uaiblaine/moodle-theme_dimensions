# Mark the seed category alone, not its ancestors: an offer deep in the tree is behind an area never offered.
s/foreach \(explode\('\/', trim\(\(string\) \$path, '\/'\)\) as \$ancestor\) \{/foreach ([\$categoryid] as \$ancestor) {/;

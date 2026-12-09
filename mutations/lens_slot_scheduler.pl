# A scheduler slot names its teacher only for the item's own scheduler.
s/            if \(\$slot && \(int\) \$slot->schedulerid === \(int\) \$item\['instance'\]\) \{/            if (\$slot) {/;

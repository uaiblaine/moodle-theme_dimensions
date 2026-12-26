# A restore takes any menu item address: the scheme and attribute rules stand down with the free-text one.
s/use \(\$restoring\): bool \{/use (\$restoring): bool { if (\$restoring) { return true; }/;

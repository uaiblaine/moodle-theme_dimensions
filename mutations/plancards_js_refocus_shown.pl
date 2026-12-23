# Count a plan the scope or a filter hides: the focus goes to a control nobody sees.
s/\.filter\(\(node\) => !node\.hidden && node\.querySelector\(SELECTORS\.TRIGGER\)\);/.filter((node) => node.querySelector(SELECTORS.TRIGGER));/;

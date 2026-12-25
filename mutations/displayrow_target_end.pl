# Let a line break end the target: without D the dollar matches before it.
s/(\[A-Za-z0-9_-\]\*\$\/)D'/$1'/;

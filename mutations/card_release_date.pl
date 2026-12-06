# A program that starts later is read as waiting for the previous step.
s/if \(\$unlocksat > 0\) \{\n            return get_string\(.category_state_lockeduntil./if (false) {\n            return get_string('category_state_lockeduntil'/;

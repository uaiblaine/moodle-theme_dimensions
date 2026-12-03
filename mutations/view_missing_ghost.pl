# Leave a missing (or ambiguous) course to core for a logged-in reader: core's error then tells it from an unlisted one.
s/if \(\$found === null\) \{\n(\s*)return self::ANSWER_GHOST;/if (\$found === null) {\n$1return null;/;

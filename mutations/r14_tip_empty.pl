# Name a trigger's tooltip from a name not filled yet.
s/if \(name\) \{(\s*trigger\.setAttribute)/if (name !== undefined) {$1/;

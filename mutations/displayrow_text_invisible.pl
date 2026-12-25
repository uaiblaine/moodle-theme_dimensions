# Judge emptiness by the string alone: zero-width characters make a link with no name.
s/if \(!preg_match\('\/\[\^\\p\{Z\}\\p\{C\}\]\/u', \$text\)\)/if (\$text === '')/;

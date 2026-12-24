# Take the focus whatever holds it: out of a dialogue still open, or from a control the reader moved to.
s/if \(id === '' \|\| \(document\.activeElement && document\.activeElement !== document\.body\)\) \{/if (id === '') {/;

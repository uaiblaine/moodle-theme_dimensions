# Guest access is a free way in whether or not it asks for a password.
s/if \(\$type === 'guest' && \(string\) \$instance->password === ''\) \{/if (\$type === 'guest') {/;

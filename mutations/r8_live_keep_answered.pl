# The earlier code: every key read is kept, the ones the provider left unanswered too, so a key the backoff held reads as
# fresh no evidence for FRESH seconds after the backoff ends.
s/if \(array_key_exists\(\$key, \$read\)\) \{/if (true) {/;

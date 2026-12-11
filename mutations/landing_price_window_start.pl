# A fee or paypal window that opens later already takes a payment and states its price.
s/if \(\$instance->enrolstartdate != 0 && \$instance->enrolstartdate > \$now\) \{/if (false) {/;

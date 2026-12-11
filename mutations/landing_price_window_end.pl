# A fee or paypal window that ended still takes a payment and states its price.
s/if \(\$instance->enrolenddate != 0 && \$instance->enrolenddate < \$now\) \{/if (false) {/;

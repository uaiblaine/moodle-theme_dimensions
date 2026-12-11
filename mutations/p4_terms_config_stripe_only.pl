# Every gateway's configuration is selected, not Stripe's alone.
s/CASE WHEN g\.gateway = :stripe THEN g\.config ELSE NULL END AS config/g.config AS config/;

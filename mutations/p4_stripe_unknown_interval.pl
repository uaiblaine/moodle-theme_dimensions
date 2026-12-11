# A missing or unknown interval is no terms again, instead of paygw_stripe's own default, monthly.
s/return self::DEFAULT_PERIOD;/return null;/g;

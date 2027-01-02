# The plans of a person tell the identity fields over core's refusal.
s/self::PLANS => plan::can_read_user\(\$userid\) \|\| plan::can_read_user_draft\(\$userid\)/self::PLANS => true/;

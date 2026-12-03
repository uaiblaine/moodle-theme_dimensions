# Never ghost an existing course on /course/view.php: the redirect to its enrolment page then tells it from a missing one.
s/return self::withholds\(\(int\) \$found->id, \$predicate, \$found, self::SCRIPT_VIEW\) \? self::ANSWER_GHOST : null;/return null;/;

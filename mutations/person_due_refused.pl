# The plans core refuses this reader stop the page with an error.
s/(list_user_plans\(\(int\) \$this->user->id\);\n\s+\} catch \()\\moodle_exception/$1\\LogicException/;

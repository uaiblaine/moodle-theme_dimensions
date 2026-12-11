# Less than a day is stated as an access period of zero days.
s/'access' => \$days < 1 \? null : \[/'access' => false ? null : [/;
